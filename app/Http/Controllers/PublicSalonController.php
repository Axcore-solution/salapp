<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\SalonSettings;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Services\Availability;
use App\Services\Booking;
use App\Services\Cancellations;
use App\Support\Fmt;
use App\Support\Ics;
use App\Support\PaymentOptions;
use App\Support\SalonTime;
use Axcore\CoreSaas\Exceptions\PaymentException;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Services\OnlinePayments;
use Axcore\CoreSaas\Support\Locales;
use Axcore\CoreSaas\Support\Tenant;
use Carbon\Carbon as BaseCarbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use RuntimeException;

/** Public, no-login pages: a salon's profile + booking wizard, and a client's own appointment page. */
class PublicSalonController extends Controller
{
    private function salon(string $slug): Organization
    {
        $org = Organization::where('slug', $slug)->firstOrFail();
        abort_unless(SalonSettings::for($org)->public_enabled, 404);
        Tenant::set($org);

        return $org;
    }

    private function byToken(string $token): Appointment
    {
        abort_unless(strlen($token) === 32, 404);
        $a = Appointment::withoutGlobalScopes()->with('organization', 'staff', 'lines', 'payments')->where('token', $token)->firstOrFail();
        Tenant::set($a->organization);

        return $a;
    }

    /** Client pages follow the language picked now (?lang= or cookie), else the language the client booked in. */
    private function clientLocale(Appointment $a, Request $request): void
    {
        $explicit = $request->query('lang') ?: $request->cookie('lang');
        if (! (is_string($explicit) && Locales::valid($explicit)) && Locales::valid($a->locale)) {
            app()->setLocale($a->locale);
            BaseCarbon::setLocale(Locales::base($a->locale));
        }
    }

    /** Active gateways that can take the salon's currency (USD, EUR, GBP), whatever the payment settings say. */
    public static function gatewayProviders(Organization $org): array
    {
        if (! in_array(strtoupper((string) $org->currency), ['USD', 'EUR', 'GBP'], true)) {
            return [];
        }

        return app(OnlinePayments::class)->availableProviders($org);
    }

    /** Providers a client may actually use: none when the salon accepts cash only. */
    public static function onlineProviders(Organization $org): array
    {
        $settings = SalonSettings::for($org);
        if (! PaymentOptions::onlineWanted((string) $settings->payment_methods)) {
            return [];
        }

        return self::gatewayProviders($org);
    }

    /** The payment choices (cash|deposit|full) the public page offers. Falls back to cash when online cannot work. */
    public static function paymentChoices(Organization $org): array
    {
        $settings = SalonSettings::for($org);

        return PaymentOptions::choices((string) $settings->payment_methods, (string) $settings->online_options, (int) $settings->deposit_percent, count(self::onlineProviders($org)) > 0);
    }

    public function show(string $slug): View
    {
        $org = $this->salon($slug);
        $settings = SalonSettings::for($org);

        $staff = Staff::where('active', true)->with('services')->orderBy('sort')->orderBy('id')->get();
        $served = $staff->flatMap(fn ($s) => $s->services->pluck('id'))->unique();
        $categories = ServiceCategory::where('active', true)->with(['services' => fn ($q) => $q->where('active', true)->whereIn('id', $served)])->orderBy('sort')->orderBy('name')->get()
            ->filter(fn ($c) => $c->services->isNotEmpty())->values();
        $loose = Service::where('active', true)->whereNull('category_id')->whereIn('id', $served)->orderBy('sort')->get();

        $hours = $this->openingSummary($staff);
        $choices = self::paymentChoices($org);
        $js = [
            'slotsUrl' => route('salon.slots', $slug),
            'today' => SalonTime::today($org)->toDateString(),
            'maxDate' => SalonTime::today($org)->addDays($settings->max_days)->toDateString(),
            'currency' => Fmt::currency(),
            'deposit' => $settings->deposit_percent,
            'choices' => $choices,
            'staff' => $staff->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'title' => $s->title, 'photo' => $s->photoUrl(), 'services' => $s->services->pluck('id')->values()])->values(),
            'services' => $categories->flatMap->services->concat($loose)->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'minutes' => $s->duration_minutes, 'price' => $s->price_cents / 100, 'priceLabel' => Fmt::money($s->price_cents / 100), 'durationLabel' => Service::durationLabel($s->duration_minutes)])->values(),
            'i18n' => [
                'any' => __('Any available'), 'noSlots' => __('No times available on this day. Try another date.'), 'pickService' => __('Choose at least one service to continue.'),
                'loading' => __('Loading times...'), 'total' => __('Total'), 'min' => __(':n min'), 'selected' => __(':n selected'), 'dep' => __('Deposit due now'), 'dueNow' => __('Due now (paid in full)'), 'payNow' => __('Pay :amount and confirm'),
                'payDeposit' => __('Pay deposit :amount now'), 'payFull' => __('Pay in full :amount now'),
                'pickTime' => __('Please choose a time.'), 'dayClosed' => __('Closed'), 'error' => __('Something went wrong. Please try again.'),
                'chooseTime' => __('Choose a time'), 'addDetails' => __('Add your details'), 'confirm' => __('Confirm booking'), 'today' => __('Today'),
                'morning' => __('Morning'), 'afternoon' => __('Afternoon'), 'evening' => __('Evening'), 'service1' => __('1 service'), 'servicesN' => __(':n services'),
            ],
        ];

        return view('public.salon', [
            'org' => $org, 'settings' => $settings, 'categories' => $categories, 'loose' => $loose, 'staff' => $staff, 'hours' => $hours,
            'providers' => self::onlineProviders($org), 'choices' => $choices, 'js' => $js, 'currencyOnline' => in_array(strtoupper((string) $org->currency), ['USD', 'EUR', 'GBP'], true),
        ]);
    }

    /** Weekly opening summary: the union of all staff hours per weekday. */
    private function openingSummary($staff): array
    {
        $rows = [];
        foreach (Staff::dayLabels() as $k => $label) {
            $w = $staff->flatMap(fn ($s) => $s->working_hours[$k] ?? [])->filter(fn ($x) => ! empty($x[0]) && ! empty($x[1]))->values();
            if ($w->isEmpty()) {
                $rows[$label] = __('Closed');
                continue;
            }
            $from = $w->min(fn ($x) => $x[0]);
            $to = $w->max(fn ($x) => $x[1]);
            $rows[$label] = __(':from to :to', ['from' => Fmt::time(Carbon::createFromFormat('H:i', $from)), 'to' => Fmt::time(Carbon::createFromFormat('H:i', $to))]);
        }

        return $rows;
    }

    public function slots(Request $request, string $slug, Booking $booking): JsonResponse
    {
        $org = $this->salon($slug);
        $data = $request->validate([
            'services' => ['required', 'array', 'min:1', 'max:8'], 'services.*' => ['integer'],
            'staff' => ['nullable', 'string', 'max:12', 'regex:/^(any|\d+)$/'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);
        $services = $booking->services($org, $data['services']);
        if ($services->isEmpty()) {
            return response()->json(['slots' => []]);
        }

        $settings = SalonSettings::for($org);
        $today = SalonTime::today($org);
        $date = Carbon::parse($data['date']);
        if ($date->lt($today) || $date->gt($today->copy()->addDays($settings->max_days))) {
            return response()->json(['slots' => []]);
        }

        $tz = SalonTime::tzName($org);
        $slots = collect((new Availability($org))->slots($services, $data['staff'] ?? 'any', $data['date']))->map(fn ($s) => [
            'time' => $s['time'], 'label' => Fmt::time(Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$s['time'], $tz)), 'staff' => $s['staff'],
        ])->values();

        return response()->json(['slots' => $slots, 'minutes' => $services->sum('duration_minutes')]);
    }

    public function book(Request $request, string $slug, Booking $booking): RedirectResponse
    {
        $org = $this->salon($slug);
        $data = $request->validate([
            'services' => ['required', 'array', 'min:1', 'max:8'], 'services.*' => ['integer'],
            'staff' => ['required', 'string', 'max:12', 'regex:/^(any|\d+)$/'],
            'date' => ['required', 'date_format:Y-m-d'], 'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[0-9+()\-\s.]+$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_choice' => ['nullable', 'in:cash,deposit,full'],
            'payment_mode' => ['nullable', 'in:cash,online'],
            'provider' => ['nullable', 'in:stripe,paypal'],
            'website' => ['nullable', 'max:0'], // honeypot
        ], ['phone.regex' => __('Please enter a valid phone number.'), 'website.max' => __('Something went wrong. Please try again.')]);

        // What the client may pick is decided here from the salon's settings; a forged value can never widen it.
        $providers = self::onlineProviders($org);
        $allowed = self::paymentChoices($org);
        $choice = $data['payment_choice'] ?? null;
        if ($choice === null && isset($data['payment_mode'])) {
            $choice = $data['payment_mode'] === 'cash' ? 'cash' : (in_array('deposit', $allowed, true) ? 'deposit' : (in_array('full', $allowed, true) ? 'full' : 'online-unavailable'));
        }
        if ($choice === null && count($allowed) === 1) {
            $choice = $allowed[0];
        }
        if ($choice === null || ! in_array($choice, $allowed, true)) {
            $msg = $choice === null ? __('Please choose how you would like to pay.') : (in_array($choice, ['deposit', 'full', 'online-unavailable'], true) && count($providers) === 0
                ? __('Online payment is not available right now. Please choose to pay at the salon.') : __('That payment option is not available. Please choose one of the options shown.'));

            return back()->withInput()->withErrors(['payment_choice' => $msg]);
        }
        $online = $choice !== 'cash';
        if ($online) {
            $provider = $data['provider'] ?? array_key_first($providers);
            if (! $provider || ! isset($providers[$provider])) {
                return back()->withInput()->withErrors(['payment_choice' => __('Online payment is not available right now. Please choose to pay at the salon.')]);
            }
        }

        try {
            $a = $booking->create($org, [
                'service_ids' => $data['services'], 'staff_id' => $data['staff'], 'date' => $data['date'], 'time' => $data['time'],
                'name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null, 'notes' => $data['notes'] ?? null,
                'payment_mode' => $online ? 'online' : 'cash', 'online_kind' => $online ? $choice : null, 'locale' => app()->getLocale(),
            ], 'online');
        } catch (RuntimeException $e) {
            $msg = self::safeMessage($e);
            return back()->withInput()->withErrors(['time' => $msg]);
        }

        if ($a->status === 'pending_payment') {
            try {
                $started = app(OnlinePayments::class)->start($org, $a->deposit_cents, (string) $org->currency, $a->deposit_cents >= $a->total_cents ? __('Payment for your appointment at :salon', ['salon' => $org->name]) : __('Deposit for your appointment at :salon', ['salon' => $org->name]), $a, ['email' => $a->email, 'name' => $a->name], $provider);

                return redirect()->away($started['redirect_url']);
            } catch (PaymentException $e) {
                $a->update(['status' => 'expired', 'hold_expires_at' => null]);

                return back()->withInput()->withErrors(['payment_choice' => $e->getMessage()]);
            } catch (\Throwable $e) {
                report($e);
                $a->update(['status' => 'expired', 'hold_expires_at' => null]);

                return back()->withInput()->withErrors(['payment_choice' => __('Online payment is not available right now. Please choose to pay at the salon.')]);
            }
        }

        $booking->notifyConfirmed($a);

        return redirect()->route('appointments.public', $a->token);
    }

    public function appointment(Request $request, string $token): View
    {
        $a = $this->byToken($token);
        $this->clientLocale($a, $request);
        $cancellations = app(Cancellations::class);
        $canCancel = in_array($a->status, ['pending_payment', 'confirmed'], true) && $a->starts_at->gt(now());
        $preview = $canCancel ? $cancellations->preview($a, 'client') : null;
        $settings = SalonSettings::for($a->organization);

        return view('public.appointment', [
            'a' => $a, 'org' => $a->organization, 'google' => Ics::googleLink($a), 'outlook' => Ics::outlookLink($a),
            'canCancel' => $canCancel, 'preview' => $preview, 'previewText' => $preview ? $cancellations->describe($preview, $a->organization->currency) : null,
            'settings' => $settings,
        ]);
    }

    public function appointmentIcs(Request $request, string $token): Response
    {
        $a = $this->byToken($token);
        $this->clientLocale($a, $request);

        return response(Ics::calendar(__('Appointments'), [$a]), 200, ['Content-Type' => 'text/calendar; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="appointment.ics"']);
    }

    public function cancel(Request $request, string $token, Cancellations $cancellations): RedirectResponse
    {
        $a = $this->byToken($token);
        $this->clientLocale($a, $request);
        abort_unless(in_array($a->status, ['pending_payment', 'confirmed'], true) && $a->starts_at->gt(now()), 403);

        try {
            $r = $cancellations->cancel($a, 'client');
        } catch (RuntimeException $e) {
            $msg = self::safeMessage($e);
            return redirect()->route('appointments.public', $token)->with('error', $msg);
        }
        $msg = $cancellations->describe($r['outcome'], $a->organization->currency);
        if ($r['outcome']['cash_due_cents'] > 0) {
            $msg .= ' '.__('The part you paid at the salon (:amount) is refunded in person.', ['amount' => Fmt::money($r['outcome']['cash_due_cents'] / 100, $a->organization->currency)]);
        }
        if ($r['online_error']) {
            $msg .= ' '.__('The online refund needs a manual check by the salon; they will contact you.');
        }

        return redirect()->route('appointments.public', $token)->with('status', __('Your appointment was cancelled.'))->with('status_detail', $msg);
    }

    /** Subscribe-able calendar feed for one staff member (Google Calendar / Outlook "from URL"). */
    public function feed(string $token): Response
    {
        $staff = Staff::withoutGlobalScopes()->with('organization')->where('calendar_token', $token)->firstOrFail();
        Tenant::set($staff->organization);
        $appointments = Appointment::withoutGlobalScopes()->with('organization', 'lines', 'staff')->where('staff_id', $staff->id)
            ->whereIn('status', ['confirmed', 'checked_in', 'completed'])->where('starts_at', '>=', now()->subDays(30))->orderBy('starts_at')->get();

        $ics = Fmt::in(Fmt::orgLocale($staff->organization), fn () => Ics::calendar($staff->name.' · Salapp', $appointments, true));

        return response($ics, 200, ['Content-Type' => 'text/calendar; charset=UTF-8', 'Cache-Control' => 'private, max-age=300']);
    }
}

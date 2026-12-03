<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Staff;
use App\Services\Availability;
use App\Services\Booking;
use App\Services\Cancellations;
use App\Services\Ledger;
use App\Support\Access;
use App\Support\Fmt;
use App\Support\SalonTime;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $org = Tenant::current();
        $user = $request->user();
        $range = in_array($request->query('range'), ['upcoming', 'today', 'past', 'all'], true) ? $request->query('range') : 'upcoming';
        $status = $request->query('status');
        $staffId = (int) $request->query('staff');
        $q = trim((string) $request->query('q'));
        $todayStart = SalonTime::dayRange(SalonTime::today($org)->toDateString(), $org);

        $query = Access::scope(Appointment::with(['staff', 'lines', 'payments']), $user);
        match ($range) {
            'today' => $query->where('starts_at', '>=', $todayStart[0])->where('starts_at', '<', $todayStart[1])->orderBy('starts_at'),
            'past' => $query->where('starts_at', '<', $todayStart[0])->orderByDesc('starts_at'),
            'all' => $query->orderByDesc('starts_at'),
            default => $query->where('starts_at', '>=', $todayStart[0])->orderBy('starts_at'),
        };
        if (array_key_exists((string) $status, Appointment::statusLabels())) {
            $query->where('status', $status);
        }
        if ($staffId && ! Access::isStaffOnly($user)) {
            $query->where('staff_id', $staffId);
        }
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like));
        }

        return view('appointments.index', [
            'appointments' => $query->paginate(25)->withQueryString(),
            'range' => $range, 'status' => $status, 'staffId' => $staffId, 'q' => $q,
            'staffList' => Access::isStaffOnly($user) ? collect() : Staff::where('active', true)->orderBy('sort')->get(),
        ]);
    }

    private function bookable(Request $request): array
    {
        $user = $request->user();
        $staff = Staff::where('active', true)->with('services')->orderBy('sort')->orderBy('id')->get();
        if (Access::isStaffOnly($user)) {
            $staff = $staff->where('id', Access::staffIdFor($user))->values();
        }

        return [$staff, Service::where('active', true)->with('category')->orderBy('sort')->orderBy('name')->get()];
    }

    public function create(Request $request): View
    {
        [$staff, $services] = $this->bookable($request);

        return view('appointments.create', [
            'staffList' => $staff, 'services' => $services, 'slotsUrl' => route('appointments.slots'),
            'prefill' => ['staff' => $request->query('staff'), 'date' => $request->query('date', SalonTime::today()->toDateString()), 'time' => $request->query('time'), 'name' => $request->query('name'), 'phone' => $request->query('phone'), 'email' => $request->query('email'), 'service' => $request->query('service')],
        ]);
    }

    /** Free times for the chosen services/staff/date (portal version: ignores lead time and the max-days limit). */
    public function slots(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate(['services' => ['required', 'array', 'min:1', 'max:8'], 'services.*' => ['integer'], 'staff' => ['nullable', 'string', 'max:12', 'regex:/^(any|\d+)$/'], 'date' => ['required', 'date_format:Y-m-d']]);
        $org = Tenant::current();
        $services = $booking->services($org, $data['services']);
        $staff = $data['staff'] ?? 'any';
        if (Access::isStaffOnly($request->user())) {
            $staff = (string) Access::staffIdFor($request->user());
        }
        $tz = SalonTime::tzName($org);
        $slots = collect((new Availability($org))->slots($services, $staff, $data['date'], false))->map(fn ($s) => [
            'time' => $s['time'], 'label' => Fmt::time(Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$s['time'], $tz)),
        ])->values();

        return response()->json(['slots' => $slots]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'services' => ['required', 'array', 'min:1', 'max:8'], 'services.*' => ['integer'],
            'staff_id' => ['required', 'integer'], 'date' => ['required', 'date_format:Y-m-d'], 'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[0-9+()\-\s.]+$/'],
            'email' => ['nullable', 'email', 'max:160'], 'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $user = $request->user();
        $staffId = Access::isStaffOnly($user) ? Access::staffIdFor($user) : (int) $data['staff_id'];
        abort_unless($staffId && Staff::where('active', true)->whereKey($staffId)->exists(), 422);

        try {
            $a = $booking->create(Tenant::current(), [
                'service_ids' => $data['services'], 'staff_id' => $staffId, 'date' => $data['date'], 'time' => $data['time'], 'name' => $data['name'], 'phone' => $data['phone'],
                'email' => $data['email'] ?? null, 'notes' => $data['notes'] ?? null, 'payment_mode' => 'cash', 'locale' => Tenant::current()->locale,
            ], 'reception');
        } catch (RuntimeException $e) {
            $msg = self::safeMessage($e);
            return back()->withInput()->withErrors(['time' => $msg]);
        }
        $booking->notifyConfirmed($a);

        return redirect()->route('appointments.show', $a)->with('status', __('Booking created'))->with('status_detail', __(':name at :time', ['name' => $a->name, 'time' => Fmt::time($a->localStart())]));
    }

    public function show(Appointment $appointment, Cancellations $cancellations): View
    {
        $a = $this->seeAppointment($appointment)->load('staff', 'client', 'lines', 'payments.user');
        $user = auth()->user();
        $previewClient = $a->isActive() ? $cancellations->preview($a, 'client') : null;

        return view('appointments.show', [
            'a' => $a, 'org' => Tenant::current(), 'previewClient' => $previewClient,
            'previewText' => $previewClient ? $cancellations->describe($previewClient) : null,
            'fullRefund' => $a->isActive() ? $cancellations->preview($a, 'salon') : null,
            'canManage' => ! Access::isStaffOnly($user) || true,
        ]);
    }

    public function reschedule(Request $request, Appointment $appointment): JsonResponse
    {
        $a = $this->seeAppointment($appointment);
        abort_unless($a->isActive(), 422);
        $data = $request->validate(['staff_id' => ['nullable', 'integer'], 'date' => ['required', 'date_format:Y-m-d'], 'time' => ['required', 'date_format:H:i']]);
        $org = Tenant::current();
        $staffId = Access::isStaffOnly($request->user()) ? $a->staff_id : (int) ($data['staff_id'] ?? $a->staff_id);
        $staff = Staff::where('active', true)->find($staffId);
        $start = SalonTime::toUtc($data['date'], $data['time'], $org);
        if (! $staff || ! $start) {
            return response()->json(['ok' => false, 'message' => __('That time does not exist on the calendar.')], 422);
        }
        $end = $start->copy()->addMinutes($a->durationMinutes());

        try {
            Booking::readCommitted();
            DB::transaction(function () use ($a, $staff, $start, $end, $org) {
                Staff::withoutGlobalScopes()->whereKey($staff->id)->lockForUpdate()->first();
                if ((new Availability($org))->conflicts($staff->id, $start, $end, $a->id, false)) {
                    throw new RuntimeException(__('That time is already taken.'));
                }
                $a->update(['staff_id' => $staff->id, 'starts_at' => $start, 'ends_at' => $end, 'reminded_at' => null]);
            });
        } catch (RuntimeException $e) {
            $msg = self::safeMessage($e);
            return response()->json(['ok' => false, 'message' => $msg], 409);
        }

        return response()->json(['ok' => true, 'message' => __('Appointment moved to :time', ['time' => Fmt::time($a->fresh()->localStart())])]);
    }

    public function confirm(Appointment $appointment): RedirectResponse
    {
        $a = $this->seeAppointment($appointment);
        abort_unless($a->status === 'pending_payment', 422);
        $a->update(['status' => 'confirmed', 'hold_expires_at' => null]);

        return back()->with('status', __('Booking confirmed'));
    }

    public function checkIn(Appointment $appointment): RedirectResponse
    {
        $a = $this->seeAppointment($appointment);
        abort_unless($a->status === 'confirmed', 422);
        $a->update(['status' => 'checked_in', 'checked_in_at' => now()]);

        return back()->with('status', __('Checked in'))->with('status_detail', $a->name);
    }

    /** Completes the visit; any amount entered is recorded as a payment first. */
    public function complete(Request $request, Appointment $appointment): RedirectResponse
    {
        $a = $this->seeAppointment($appointment);
        abort_unless(in_array($a->status, ['confirmed', 'checked_in'], true), 422);
        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'], 'method' => ['nullable', 'in:'.implode(',', Payment::METHODS)]]);
        $cents = (int) round(((float) ($data['amount'] ?? 0)) * 100);

        DB::transaction(function () use ($a, $data, $cents, $request) {
            if ($cents > 0) {
                Ledger::record($a, $data['method'] ?? 'cash', Ledger::kindFor($a->load('payments'), $cents), $cents, $request->user());
            }
            $a->update(['status' => 'completed', 'completed_at' => now(), 'checked_in_at' => $a->checked_in_at ?? now()]);
        });
        $a->load('payments');

        return redirect()->route('appointments.show', $a)->with('status', __('Appointment completed'))
            ->with('status_detail', $a->balanceCents() > 0 ? __('Outstanding balance: :amount', ['amount' => Fmt::money($a->balanceCents() / 100)]) : null);
    }

    public function cancel(Request $request, Appointment $appointment, Cancellations $cancellations): RedirectResponse
    {
        $a = $this->seeAppointment($appointment);
        $data = $request->validate(['mode' => ['nullable', 'in:full,policy,custom'], 'custom_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000']]);
        $mode = $data['mode'] ?? 'full';

        try {
            $r = $cancellations->cancel($a, 'salon', $mode, isset($data['custom_amount']) ? (int) round($data['custom_amount'] * 100) : null, $request->user());
        } catch (RuntimeException $e) {
            $msg = self::safeMessage($e);
            return back()->with('error', $msg);
        }
        $detail = $cancellations->describe($r['outcome']);
        if ($r['outcome']['cash_due_cents'] > 0) {
            $detail .= ' '.__('Refund due in person: :amount.', ['amount' => Fmt::money($r['outcome']['cash_due_cents'] / 100)]);
        }
        if ($r['online_error']) {
            $detail .= ' '.$r['online_error'];
        }

        return redirect()->route('appointments.show', $a)->with('status', __('Appointment cancelled'))->with('status_detail', $detail);
    }

    public function noShow(Request $request, Appointment $appointment, Cancellations $cancellations): RedirectResponse
    {
        $a = $this->seeAppointment($appointment);
        try {
            $r = $cancellations->cancel($a, 'salon', 'policy', null, $request->user(), true);
        } catch (RuntimeException $e) {
            $msg = self::safeMessage($e);
            return back()->with('error', $msg);
        }

        return redirect()->route('appointments.show', $a)->with('status', __('Marked as no-show'))->with('status_detail', $cancellations->describe($r['outcome']));
    }
}

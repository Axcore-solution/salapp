<?php

namespace App\Services;

use App\Mail\SalonMail;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Client;
use App\Models\SalonSettings;
use App\Models\Service;
use App\Models\Staff;
use App\Support\PaymentOptions;
use App\Support\SalonTime;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Support\Locales;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class Booking
{
    /**
     * Creates an appointment. The candidate staff rows are locked FOR UPDATE inside one transaction and availability is
     * re-checked under that lock, so two people can never take the same time with the same person.
     *
     * $data: service_ids[], staff_id ('any'|id), date (Y-m-d, salon-local) + time (H:i) OR starts_at_utc, name, phone, email?, notes?,
     *        payment_mode (cash|online), online_kind? (deposit|full, online only; default deposit), locale?
     * $source: 'online' enforces opening hours, lead time and max days; 'reception' only refuses double booking.
     *
     * @throws RuntimeException with a user-readable message
     */
    public function create(Organization $org, array $data, string $source = 'online'): Appointment
    {
        $settings = SalonSettings::for($org);
        $services = $this->services($org, (array) ($data['service_ids'] ?? []));
        if ($services->isEmpty()) {
            throw new RuntimeException(__('Please choose at least one service.'));
        }

        $start = isset($data['starts_at_utc']) ? Carbon::parse($data['starts_at_utc'])->utc() : SalonTime::toUtc((string) $data['date'], (string) $data['time'], $org);
        if (! $start) {
            throw new RuntimeException(__('That time does not exist on the calendar. Please choose another slot.'));
        }
        $duration = (int) $services->sum('duration_minutes');
        $end = $start->copy()->addMinutes($duration);
        $availability = new Availability($org);
        $online = $source === 'online';
        $choice = $data['staff_id'] ?? 'any';
        $mode = ($data['payment_mode'] ?? 'cash') === 'online' ? 'online' : 'cash';
        $kind = ($data['online_kind'] ?? 'deposit') === 'full' ? 'full' : 'deposit';
        if ($online && $mode === 'online') {
            // Public bookings can only use what the salon allows; the amount is never taken from the request.
            $kind = match ($settings->online_options) {
                'full_only' => 'full',
                'deposit_only' => 'deposit',
                default => $kind,
            };
        }

        if ($online && ! $availability->withinRules($start)) {
            throw new RuntimeException(__('That time is no longer available. Please choose another slot.'));
        }

        self::readCommitted();

        return DB::transaction(function () use ($org, $settings, $services, $data, $start, $end, $availability, $online, $choice, $mode, $kind, $source) {
            // Lock in a stable order (id) so concurrent bookings cannot deadlock.
            $candidates = $online ? $availability->eligibleStaff($services, $choice)
                : Staff::withoutGlobalScopes()->with(['services', 'timeOff'])->where('organization_id', $org->id)->where('active', true)->when($choice !== 'any', fn ($q) => $q->whereKey((int) $choice))->orderBy('id')->get();
            Staff::withoutGlobalScopes()->whereIn('id', $candidates->pluck('id')->sort()->values())->orderBy('id')->lockForUpdate()->get();

            $staff = $candidates->first(function (Staff $s) use ($availability, $start, $end, $online) {
                if ($availability->conflicts($s->id, $start, $end, null, $online)) {
                    return false;
                }

                return ! $online || $availability->withinHours($s, $start, $end);
            });
            if (! $staff) {
                throw new RuntimeException(__('That time was just taken. Please choose another slot.'));
            }

            $staff->loadMissing('services');
            $total = (int) $services->sum(fn (Service $s) => $staff->priceFor($s));
            $deposit = 0;
            if ($mode === 'online') {
                $deposit = PaymentOptions::amountDue($kind, $total, (int) $settings->deposit_percent);
                if ($deposit <= 0) {
                    $mode = 'cash';
                }
            }

            // Serialise client creation per salon: the next client number (max + 1) and the unique phone key collide when two first-time clients book at once.
            SalonSettings::withoutGlobalScopes()->where('organization_id', $org->id)->lockForUpdate()->first();
            $client = Client::withoutGlobalScopes()->where('organization_id', $org->id)->where('phone_key', Client::phoneKey($data['phone']))->lockForUpdate()->first() // locking read: sees clients committed by a concurrent booking
                ?? Client::withoutGlobalScopes()->create(['organization_id' => $org->id, 'name' => $data['name'], 'phone' => $data['phone'], 'phone_key' => Client::phoneKey($data['phone']), 'email' => $data['email'] ?? null]);
            if (! empty($data['email']) && ! $client->email) {
                $client->update(['email' => $data['email']]);
            }

            $a = Appointment::withoutGlobalScopes()->create([
                'organization_id' => $org->id, 'staff_id' => $staff->id, 'client_id' => $client->id,
                'name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null, 'notes' => $data['notes'] ?? null,
                'starts_at' => $start, 'ends_at' => $end,
                'status' => $mode === 'online' ? 'pending_payment' : 'confirmed',
                'hold_expires_at' => $mode === 'online' ? now()->addMinutes(Appointment::HOLD_MINUTES) : null,
                'payment_mode' => $mode, 'source' => $source, 'locale' => Locales::valid($data['locale'] ?? null) ? $data['locale'] : null,
                'total_cents' => $total, 'deposit_cents' => $deposit,
            ]);
            foreach ($services->values() as $i => $svc) {
                AppointmentService::create(['appointment_id' => $a->id, 'service_id' => $svc->id, 'name' => $svc->name, 'duration_minutes' => $svc->duration_minutes, 'price_cents' => $staff->priceFor($svc), 'sort' => $i]);
            }

            return $a;
        });
    }

    /**
     * The availability re-check under the staff lock must see bookings that other requests committed while this one waited for the lock.
     * With MySQL's default REPEATABLE READ the transaction's snapshot predates the lock, so two simultaneous bookings could both pass the check.
     * Applies to the next transaction only.
     */
    public static function readCommitted(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }
    }

    /** Active menu services by id, keeping the order the client chose (max 8). */
    public function services(Organization $org, array $ids): \Illuminate\Support\Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $found = Service::withoutGlobalScopes()->where('organization_id', $org->id)->where('active', true)->whereIn('id', array_slice($ids, 0, 8))->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $found->get($id))->filter()->values();
    }

    /** Emails after a booking becomes confirmed (cash booking, or online payment received). */
    public function notifyConfirmed(Appointment $a): void
    {
        $a->load('staff.user', 'organization', 'lines', 'payments');
        $targets = [[$a->email, SalonMail::bookedForClient($a)]];
        foreach (array_unique(array_filter([$a->organization->billing_email, SalonSettings::for($a->organization)->notify_email, $a->staff?->user?->email])) as $to) {
            $targets[] = [$to, SalonMail::bookedForSalon($a)];
        }
        $this->send($targets);
    }

    public function send(array $targets): void
    {
        foreach ($targets as [$to, $mail]) {
            if ($to) {
                try {
                    Mail::to($to)->sendNow($mail);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }
    }

    /** Releases online bookings whose 15-minute payment hold ran out. Returns how many were expired. */
    public function expireHolds(): int
    {
        $n = 0;
        Appointment::withoutGlobalScopes()->where('status', 'pending_payment')->where('hold_expires_at', '<', now())->each(function (Appointment $a) use (&$n) {
            DB::transaction(function () use ($a, &$n) {
                $row = Appointment::withoutGlobalScopes()->lockForUpdate()->find($a->id);
                if ($row && $row->status === 'pending_payment' && $row->hold_expires_at < now()) {
                    $row->update(['status' => 'expired']);
                    $n++;
                }
            });
        });

        return $n;
    }
}

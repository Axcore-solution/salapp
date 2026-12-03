<?php

namespace App\Services;

use App\Models\Appointment;
use Axcore\CoreSaas\Events\OnlinePaymentRefunded;
use Axcore\CoreSaas\Events\OnlinePaymentSucceeded;
use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Services\OnlinePayments;
use Illuminate\Support\Facades\DB;

/** Glue between the core OnlinePayments module and appointments: confirm on payment, book refunds, send the client back. */
class OnlinePaymentHandler
{
    private static function appointmentFor(OnlinePayment $p): ?Appointment
    {
        if ($p->payable_type !== (new Appointment)->getMorphClass()) {
            return null;
        }

        return Appointment::withoutGlobalScopes()->with('organization')->find($p->payable_id);
    }

    public function succeeded(OnlinePaymentSucceeded $event): void
    {
        $p = $event->payment;
        $appt = self::appointmentFor($p);
        if (! $appt) {
            return;
        }

        $confirmed = false;
        $conflict = false;
        DB::transaction(function () use ($appt, $p, &$confirmed, &$conflict) {
            $row = Appointment::withoutGlobalScopes()->lockForUpdate()->find($appt->id);
            $kind = $p->amount_cents >= $row->total_cents ? 'full' : 'deposit';
            Ledger::record($row->setRelation('organization', $appt->organization), 'online', $kind, (int) $p->amount_cents, null, $p->id, 'op:'.$p->id, $p->provider);

            if ($row->status === 'pending_payment') {
                $row->update(['status' => 'confirmed', 'hold_expires_at' => null]);
                $confirmed = true;
            } elseif ($row->status === 'expired') {
                // Paid after the hold ran out: keep the booking only if the time is still free.
                $av = new Availability($appt->organization);
                if ($av->conflicts($row->staff_id, $row->starts_at, $row->ends_at, $row->id)) {
                    $conflict = true;
                } else {
                    $row->update(['status' => 'confirmed', 'hold_expires_at' => null]);
                    $confirmed = true;
                }
            }
        });

        if ($confirmed) {
            app(Booking::class)->notifyConfirmed($appt->fresh());
        } elseif ($conflict) {
            // The slot was taken while the client was paying: give the money back through the gateway.
            try {
                app(OnlinePayments::class)->refund($p, (int) $p->amount_cents, 'Time slot no longer available');
            } catch (\Throwable $e) {
                report($e);
                Appointment::withoutGlobalScopes()->whereKey($appt->id)->increment('refund_due_cents', (int) $p->amount_cents);
            }
        }
    }

    public function refunded(OnlinePaymentRefunded $event): void
    {
        $appt = self::appointmentFor($event->payment);
        if ($appt) {
            Ledger::record($appt, 'online', 'refund', (int) $event->refund->amount_cents, null, $event->payment->id, 'olr:'.$event->refund->id, $event->refund->reason);
        }
    }

    /** Where the client lands after the gateway: the appointment page (paid) or back to the salon page (failed / cancelled). */
    public static function returnTo(OnlinePayment $payment, string $outcome)
    {
        $appt = self::appointmentFor($payment);
        if (! $appt) {
            return null;
        }

        if ($outcome === 'succeeded' || $outcome === 'pending') {
            return redirect()->route('appointments.public', $appt->token)
                ->with($outcome === 'succeeded' ? 'status' : 'notice', $outcome === 'succeeded' ? __('Payment received. Your booking is confirmed.') : __('Your payment is being confirmed. This page will update shortly.'));
        }

        // Failed or cancelled: release the slot straight away.
        DB::transaction(function () use ($appt) {
            $row = Appointment::withoutGlobalScopes()->lockForUpdate()->find($appt->id);
            if ($row && $row->status === 'pending_payment' && $row->paidCents() === 0) {
                $row->update(['status' => 'expired', 'hold_expires_at' => null]);
            }
        });

        return redirect()->route('salon.public', $appt->organization->slug)->with('error', __('The payment was not completed, so the time was released. You can try again below.'));
    }

    public static function register(): void
    {
        OnlinePayments::returnUsing(fn (OnlinePayment $p, string $outcome) => self::returnTo($p, $outcome));
    }
}

<?php

namespace App\Services;

use App\Mail\SalonMail;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\SalonSettings;
use App\Models\User;
use App\Support\Fmt;
use App\Support\RefundPolicy;
use Axcore\CoreSaas\Exceptions\PaymentException;
use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Services\OnlinePayments;
use Illuminate\Support\Facades\DB;

/** Cancelling and no-shows: computes the refund outcome with RefundPolicy, then performs it (online through the gateway, cash flagged as due in person). */
class Cancellations
{
    public function __construct(private Booking $booking)
    {
    }

    public function policy(Appointment $a): RefundPolicy
    {
        return RefundPolicy::fromSettings(SalonSettings::for($a->organization_id));
    }

    /** What would happen if this appointment were cancelled now by $actor (client | salon | no_show). */
    public function preview(Appointment $a, string $actor = 'client', ?int $nowTs = null): array
    {
        $a->loadMissing('payments');

        return $this->policy($a)->evaluate($a->starts_at->getTimestamp(), $a->total_cents, max(0, $a->paidCents()), max(0, $a->onlinePaidCents()), $nowTs ?? now()->getTimestamp(), $actor);
    }

    public function describe(array $r, ?string $currency = null): string
    {
        return RefundPolicy::describe($r, fn (int $c) => Fmt::money($c / 100, $currency));
    }

    /**
     * Cancels (or marks no-show) and refunds.
     *
     * @param  string  $by    client | salon
     * @param  string  $mode  policy | full | custom (salon only: full = refund everything, custom = $customCents)
     * @return array{outcome:array, online_error:?string, appointment:Appointment}
     */
    public function cancel(Appointment $a, string $by = 'client', string $mode = 'policy', ?int $customCents = null, ?User $user = null, bool $noShow = false): array
    {
        $result = DB::transaction(function () use ($a, $by, $mode, $customCents, $noShow) {
            $row = Appointment::withoutGlobalScopes()->with('payments')->lockForUpdate()->find($a->id);
            if (! $row || ! $row->isActive()) {
                throw new \RuntimeException(__('This appointment can no longer be cancelled.'));
            }
            if ($by === 'client' && ! in_array($row->status, ['pending_payment', 'confirmed'], true)) {
                throw new \RuntimeException(__('This appointment can no longer be cancelled online. Please contact the salon.'));
            }

            $actor = $noShow ? 'no_show' : ($by === 'salon' ? 'salon' : 'client');
            $outcome = $this->preview($row, $actor);
            if ($by === 'salon' && ! $noShow && $mode === 'policy') {
                $outcome = $this->preview($row, 'client'); // owner chose "apply the policy" instead of a full refund
            }
            if ($by === 'salon' && ! $noShow && $mode === 'custom') {
                $paid = max(0, $row->paidCents());
                $r = max(0, min($paid, (int) $customCents));
                $online = min($r, max(0, $row->onlinePaidCents()));
                $outcome = ['refundable_cents' => $r, 'retained_cents' => $paid - $r, 'online_refund_cents' => $online, 'cash_due_cents' => $r - $online, 'reason' => 'custom', 'within_window' => false, 'fee_cents' => 0];
            }

            $row->update([
                'status' => $noShow ? 'no_show' : 'cancelled', 'cancelled_by' => $noShow ? 'salon' : $by, 'cancelled_at' => now(), 'hold_expires_at' => null,
                'refund_due_cents' => $outcome['cash_due_cents'],
            ]);

            return [$row, $outcome];
        });
        [$row, $outcome] = $result;

        $error = null;
        if ($outcome['online_refund_cents'] > 0) {
            $error = $this->refundOnline($row, $outcome['online_refund_cents'], $user);
            if ($error) {
                // The gateway refused: keep the money visible as owed so staff can settle it by hand.
                $row->update(['refund_due_cents' => $row->refund_due_cents + $outcome['online_refund_cents']]);
            }
        }
        $this->releasePendingOnline($row);

        if (! $noShow) {
            $this->emailCancellation($row, $outcome, $by);
        }

        return ['outcome' => $outcome, 'online_error' => $error, 'appointment' => $row->fresh()];
    }

    /** Refunds through OnlinePayments, newest payment first. The OnlinePaymentRefunded listener writes the refund rows + ledger. */
    private function refundOnline(Appointment $a, int $cents, ?User $user): ?string
    {
        $left = $cents;
        $rows = Payment::withoutGlobalScopes()->where('appointment_id', $a->id)->where('method', 'online')->whereNotNull('online_payment_id')->where('kind', '!=', 'refund')->orderByDesc('id')->get();
        $svc = app(OnlinePayments::class);
        foreach ($rows as $p) {
            if ($left <= 0) {
                break;
            }
            $op = OnlinePayment::withoutGlobalScopes()->find($p->online_payment_id);
            if (! $op) {
                continue;
            }
            $take = min($left, $op->refundable_cents());
            if ($take <= 0) {
                continue;
            }
            try {
                $svc->refund($op, $take, 'Appointment #'.$a->id.' cancelled');
                $left -= $take;
            } catch (PaymentException $e) {
                return $e->getMessage();
            } catch (\Throwable $e) {
                report($e);

                return __('The online refund could not be completed. Please refund it from your payment provider.');
            }
        }

        return $left > 0 ? __('The online refund could not be completed. Please refund it from your payment provider.') : null;
    }

    /** An online payment that was started but never finished must not be completed after the slot is released. */
    private function releasePendingOnline(Appointment $a): void
    {
        OnlinePayment::withoutGlobalScopes()->where('payable_type', $a->getMorphClass())->where('payable_id', $a->id)->whereIn('status', ['created', 'pending'])
            ->each(fn (OnlinePayment $p) => app(OnlinePayments::class)->markCancelled($p, 'appointment_cancelled'));
    }

    private function emailCancellation(Appointment $a, array $outcome, string $by): void
    {
        $a->load('staff.user', 'organization', 'lines');
        $targets = [[$a->email, SalonMail::cancelled($a, false, $outcome)]];
        foreach (array_unique(array_filter([$a->organization->billing_email, SalonSettings::for($a->organization)->notify_email, $a->staff?->user?->email])) as $to) {
            $targets[] = [$to, SalonMail::cancelled($a, true, $outcome)];
        }
        $this->booking->send($targets);
    }

    /** Staff hands over a cash refund: records the refund row + ledger debit and clears the "due in person" flag. */
    public function settleCashRefund(Appointment $a, ?User $user): ?Payment
    {
        $due = (int) $a->refund_due_cents;
        if ($due <= 0) {
            return null;
        }
        $p = Ledger::record($a, 'cash', 'refund', $due, $user, null, null, 'Cash refund handed over');
        $a->update(['refund_due_cents' => 0]);

        return $p;
    }
}

<?php

namespace App\Support;

/**
 * Pure refund rules (no database, no framework): given what was paid and when the booking is cancelled,
 * decides what goes back to the client. Everything is integer cents.
 *
 *  - salon-initiated cancellation  -> always a full refund (even when refunds are switched off)
 *  - refunds disabled              -> nothing is refunded
 *  - cancel at/before the window   -> full refund (the boundary instant counts as "in time")
 *  - cancel inside the window      -> paid minus the late fee (fee never exceeds what was paid, never below 0)
 *  - no-show                       -> retained or refunded per "no_show_keeps_deposit" (refunds disabled = retained)
 *
 * The late fee: "percent" is a share of the appointment TOTAL (feeBasis "total") or of the amount actually PAID (feeBasis "paid"),
 * half-up rounded to the cent; "fixed" is a cents amount and ignores the basis.
 * The refund is split: the online part goes back through the gateway, the cash part is "due in person".
 */
final class RefundPolicy
{
    public const FEE_TYPES = ['none', 'percent', 'fixed'];
    public const FEE_BASES = ['total', 'paid'];

    public function __construct(
        public readonly bool $enabled = true,
        public readonly int $windowHours = 24,
        public readonly string $feeType = 'none',
        public readonly int $feeValue = 0,
        public readonly bool $noShowKeeps = true,
        public readonly string $feeBasis = 'total',
    ) {
    }

    public static function fromSettings(object $s): self
    {
        return new self((bool) $s->refunds_enabled, (int) $s->refund_window_hours, (string) $s->late_cancel_fee_type, (int) $s->late_cancel_fee_value, (bool) $s->no_show_keeps_deposit, ($s->late_cancel_fee_basis ?? 'total') === 'paid' ? 'paid' : 'total');
    }

    /** Fee for a late cancellation before the cap against the amount paid. */
    public function fee(int $totalCents, ?int $paidCents = null): int
    {
        $base = $this->feeBasis === 'paid' ? max(0, (int) $paidCents) : max(0, $totalCents);

        return match ($this->feeType) {
            'percent' => intdiv($base * min(100, max(0, $this->feeValue)) * 2 + 100, 200),
            'fixed' => max(0, $this->feeValue),
            default => 0,
        };
    }

    /**
     * @param  string  $actor  client | salon | no_show
     * @return array{refundable_cents:int,retained_cents:int,online_refund_cents:int,cash_due_cents:int,reason:string,within_window:bool,fee_cents:int,fee_percent:int,fee_basis:string}
     */
    public function evaluate(int $startsAtTs, int $totalCents, int $paidCents, int $onlinePaidCents, int $cancelAtTs, string $actor = 'client'): array
    {
        $paid = max(0, $paidCents);
        $online = min($paid, max(0, $onlinePaidCents));
        $cutoff = $startsAtTs - $this->windowHours * 3600;
        $inTime = $cancelAtTs <= $cutoff;

        $pack = function (int $refundable, string $reason, int $fee = 0) use ($paid, $online, $inTime): array {
            $refundable = max(0, min($paid, $refundable));
            $onlineRefund = min($refundable, $online);

            return [
                'refundable_cents' => $refundable,
                'retained_cents' => $paid - $refundable,
                'online_refund_cents' => $onlineRefund,
                'cash_due_cents' => $refundable - $onlineRefund,
                'reason' => $reason,
                'within_window' => ! $inTime,
                'fee_cents' => $fee,
                'fee_percent' => $this->feeType === 'percent' && $fee > 0 ? min(100, max(0, $this->feeValue)) : 0,
                'fee_basis' => $this->feeBasis,
            ];
        };

        if ($paid === 0) {
            return $pack(0, 'nothing_paid');
        }
        if ($actor === 'salon') {
            return $pack($paid, 'salon_cancelled');
        }
        if ($actor === 'no_show') {
            if (! $this->enabled) {
                return $pack(0, 'refunds_disabled');
            }

            return $this->noShowKeeps ? $pack(0, 'no_show_kept') : $pack($paid, 'no_show_refunded');
        }
        if (! $this->enabled) {
            return $pack(0, 'refunds_disabled');
        }
        if ($inTime) {
            return $pack($paid, 'free_cancellation');
        }

        $fee = min($paid, $this->fee($totalCents, $paid));
        $reason = $fee <= 0 ? 'free_cancellation' : ($fee >= $paid ? 'late_fee_all' : 'late_fee');

        return $pack($paid - $fee, $reason, $fee);
    }

    /** Human sentence for a result (uses the translation helper). */
    public static function describe(array $r, \Closure $money): string
    {
        return match ($r['reason']) {
            'nothing_paid' => __('Nothing has been paid yet, so there is nothing to refund.'),
            'salon_cancelled' => __('The salon cancelled, so everything paid is refunded: :amount.', ['amount' => $money($r['refundable_cents'])]),
            'refunds_disabled' => __('This salon does not offer refunds. :amount is kept.', ['amount' => $money($r['retained_cents'])]),
            'free_cancellation' => __('Free cancellation: you are refunded :amount.', ['amount' => $money($r['refundable_cents'])]),
            'late_fee' => ($r['fee_percent'] ?? 0) > 0
                ? (($r['fee_basis'] ?? 'total') === 'paid'
                    ? __('Late cancellation: a fee of :fee (:pct% of the amount you paid) is kept and you are refunded :amount.', ['fee' => $money($r['retained_cents']), 'pct' => $r['fee_percent'], 'amount' => $money($r['refundable_cents'])])
                    : __('Late cancellation: a fee of :fee (:pct% of the appointment total) is kept and you are refunded :amount.', ['fee' => $money($r['retained_cents']), 'pct' => $r['fee_percent'], 'amount' => $money($r['refundable_cents'])]))
                : __('Late cancellation: a fee of :fee is kept and you are refunded :amount.', ['fee' => $money($r['retained_cents']), 'amount' => $money($r['refundable_cents'])]),
            'late_fee_all' => __('Late cancellation: the amount paid (:amount) is kept as a fee.', ['amount' => $money($r['retained_cents'])]),
            'no_show_kept' => __('No-show: the amount paid (:amount) is kept.', ['amount' => $money($r['retained_cents'])]),
            'no_show_refunded' => __('No-show: the amount paid is refunded: :amount.', ['amount' => $money($r['refundable_cents'])]),
            default => '',
        };
    }
}

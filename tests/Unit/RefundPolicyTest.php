<?php

namespace Tests\Unit;

use App\Support\RefundPolicy;
use PHPUnit\Framework\TestCase;

/** Pure refund rules: no framework, no database. */
class RefundPolicyTest extends TestCase
{
    private const START = 1_800_000_000; // any instant
    private const H = 3600;

    private function p(array $o = []): RefundPolicy
    {
        return new RefundPolicy($o['enabled'] ?? true, $o['window'] ?? 24, $o['type'] ?? 'none', $o['value'] ?? 0, $o['keep'] ?? true, $o['basis'] ?? 'total');
    }

    public function test_cancel_well_before_window_refunds_everything(): void
    {
        $r = $this->p()->evaluate(self::START, 10000, 3000, 3000, self::START - 48 * self::H);
        $this->assertSame(3000, $r['refundable_cents']);
        $this->assertSame(0, $r['retained_cents']);
        $this->assertSame(3000, $r['online_refund_cents']);
        $this->assertSame('free_cancellation', $r['reason']);
        $this->assertFalse($r['within_window']);
    }

    public function test_boundary_exactly_at_the_window_is_still_free(): void
    {
        $p = $this->p(['type' => 'percent', 'value' => 50]);
        $atBoundary = $p->evaluate(self::START, 10000, 3000, 3000, self::START - 24 * self::H);
        $this->assertSame(3000, $atBoundary['refundable_cents']);
        $oneSecondLate = $p->evaluate(self::START, 10000, 3000, 3000, self::START - 24 * self::H + 1);
        $this->assertSame(0, $oneSecondLate['refundable_cents']);
        $this->assertSame(3000, $oneSecondLate['retained_cents']);
        $this->assertTrue($oneSecondLate['within_window']);
        $this->assertSame('late_fee_all', $oneSecondLate['reason']);
    }

    public function test_late_cancel_percent_fee_deducted_from_paid(): void
    {
        $r = $this->p(['type' => 'percent', 'value' => 10])->evaluate(self::START, 10000, 5000, 5000, self::START - 2 * self::H);
        $this->assertSame(1000, $r['fee_cents']);
        $this->assertSame(4000, $r['refundable_cents']);
        $this->assertSame(1000, $r['retained_cents']);
        $this->assertSame('late_fee', $r['reason']);
    }

    public function test_fee_larger_than_paid_is_capped_and_never_negative(): void
    {
        $r = $this->p(['type' => 'fixed', 'value' => 9000])->evaluate(self::START, 10000, 2500, 2500, self::START - self::H);
        $this->assertSame(0, $r['refundable_cents']);
        $this->assertSame(2500, $r['retained_cents']);
        $this->assertSame(2500, $r['fee_cents']);
    }

    public function test_zero_paid_means_nothing_to_refund(): void
    {
        $r = $this->p(['type' => 'fixed', 'value' => 500])->evaluate(self::START, 10000, 0, 0, self::START - self::H);
        $this->assertSame(0, $r['refundable_cents']);
        $this->assertSame(0, $r['retained_cents']);
        $this->assertSame('nothing_paid', $r['reason']);
    }

    public function test_percent_rounding_is_half_up_to_the_cent(): void
    {
        // 12% of 1999 = 239.88 -> 240 ; 33% of 1001 = 330.33 -> 330 ; 50% of 1 = 0.5 -> 1 ; 25% of 6 = 1.5 -> 2
        $this->assertSame(240, $this->p(['type' => 'percent', 'value' => 12])->fee(1999));
        $this->assertSame(2, $this->p(['type' => 'percent', 'value' => 25])->fee(6));
        $this->assertSame(330, $this->p(['type' => 'percent', 'value' => 33])->fee(1001));
        $this->assertSame(1, $this->p(['type' => 'percent', 'value' => 50])->fee(1));
        $this->assertSame(0, $this->p(['type' => 'percent', 'value' => 50])->fee(0));
        $this->assertSame(1999, $this->p(['type' => 'percent', 'value' => 100])->fee(1999));
        $this->assertSame(0, $this->p(['type' => 'percent', 'value' => 0])->fee(1999));
        $this->assertSame(500, $this->p(['type' => 'fixed', 'value' => 500])->fee(99999));
        $this->assertSame(0, $this->p(['type' => 'none', 'value' => 500])->fee(99999));
    }

    public function test_refunds_disabled_keeps_everything_for_client_cancellations(): void
    {
        $r = $this->p(['enabled' => false])->evaluate(self::START, 10000, 3000, 3000, self::START - 72 * self::H);
        $this->assertSame(0, $r['refundable_cents']);
        $this->assertSame(3000, $r['retained_cents']);
        $this->assertSame('refunds_disabled', $r['reason']);
    }

    public function test_salon_cancellation_always_refunds_in_full_even_when_disabled_or_late(): void
    {
        $r = $this->p(['enabled' => false, 'type' => 'percent', 'value' => 100])->evaluate(self::START, 10000, 3000, 2000, self::START + 3600, 'salon');
        $this->assertSame(3000, $r['refundable_cents']);
        $this->assertSame(2000, $r['online_refund_cents']);
        $this->assertSame(1000, $r['cash_due_cents']);
        $this->assertSame('salon_cancelled', $r['reason']);
    }

    public function test_no_show_follows_the_keep_setting(): void
    {
        $kept = $this->p(['keep' => true])->evaluate(self::START, 10000, 3000, 3000, self::START + 600, 'no_show');
        $this->assertSame(0, $kept['refundable_cents']);
        $this->assertSame(3000, $kept['retained_cents']);
        $this->assertSame('no_show_kept', $kept['reason']);

        $refunded = $this->p(['keep' => false])->evaluate(self::START, 10000, 3000, 3000, self::START + 600, 'no_show');
        $this->assertSame(3000, $refunded['refundable_cents']);
        $this->assertSame('no_show_refunded', $refunded['reason']);

        $disabled = $this->p(['keep' => false, 'enabled' => false])->evaluate(self::START, 10000, 3000, 3000, self::START + 600, 'no_show');
        $this->assertSame(0, $disabled['refundable_cents'], 'refunds disabled: nothing refunded even for a no-show');
    }

    public function test_split_between_online_and_cash(): void
    {
        $r = $this->p()->evaluate(self::START, 10000, 7000, 3000, self::START - 48 * self::H);
        $this->assertSame(7000, $r['refundable_cents']);
        $this->assertSame(3000, $r['online_refund_cents']);
        $this->assertSame(4000, $r['cash_due_cents'], 'cash paid at the salon is refunded in person, never automatically');
    }

    public function test_online_amount_can_never_exceed_paid(): void
    {
        $r = $this->p()->evaluate(self::START, 10000, 1000, 5000, self::START - 48 * self::H);
        $this->assertSame(1000, $r['online_refund_cents']);
        $this->assertSame(0, $r['cash_due_cents']);
    }

    public function test_zero_hour_window_means_only_before_the_start_is_free(): void
    {
        $p = $this->p(['window' => 0, 'type' => 'fixed', 'value' => 100]);
        $this->assertSame(1000, $p->evaluate(self::START, 5000, 1000, 1000, self::START)['refundable_cents']);
        $this->assertSame(900, $p->evaluate(self::START, 5000, 1000, 1000, self::START + 1)['refundable_cents']);
    }

    public function test_fee_basis_defaults_to_the_total(): void
    {
        $this->assertSame('total', (new RefundPolicy)->feeBasis);
        // 50% of a 100.00 total with a 30.00 deposit paid: the fee is 50.00 but is capped at the 30.00 paid.
        $r = $this->p(['type' => 'percent', 'value' => 50])->evaluate(self::START, 10000, 3000, 3000, self::START - self::H);
        $this->assertSame(3000, $r['fee_cents']);
        $this->assertSame(0, $r['refundable_cents']);
        $this->assertSame('late_fee_all', $r['reason']);
    }

    public function test_paid_basis_takes_the_percent_of_what_was_paid(): void
    {
        // 50% of the 30.00 actually paid = 15.00 fee, 15.00 back.
        $r = $this->p(['type' => 'percent', 'value' => 50, 'basis' => 'paid'])->evaluate(self::START, 10000, 3000, 3000, self::START - self::H);
        $this->assertSame(1500, $r['fee_cents']);
        $this->assertSame(1500, $r['refundable_cents']);
        $this->assertSame(1500, $r['retained_cents']);
        $this->assertSame('late_fee', $r['reason']);
        $this->assertSame('paid', $r['fee_basis']);
        $this->assertSame(50, $r['fee_percent']);
    }

    public function test_total_vs_paid_basis_side_by_side(): void
    {
        // total 100.00, paid 60.00, fee 20%: total basis = 20.00, paid basis = 12.00.
        $t = $this->p(['type' => 'percent', 'value' => 20, 'basis' => 'total'])->evaluate(self::START, 10000, 6000, 6000, self::START - self::H);
        $p = $this->p(['type' => 'percent', 'value' => 20, 'basis' => 'paid'])->evaluate(self::START, 10000, 6000, 6000, self::START - self::H);
        $this->assertSame(2000, $t['fee_cents']);
        $this->assertSame(4000, $t['refundable_cents']);
        $this->assertSame(1200, $p['fee_cents']);
        $this->assertSame(4800, $p['refundable_cents']);
    }

    public function test_paid_basis_rounds_half_up_to_the_cent(): void
    {
        $p = $this->p(['type' => 'percent', 'value' => 25, 'basis' => 'paid']);
        $this->assertSame(2, $p->fee(99999, 6), '25% of 6 = 1.5 -> 2');
        $this->assertSame(1, $p->fee(99999, 5), '25% of 5 = 1.25 -> 1');
        $this->assertSame(240, $this->p(['type' => 'percent', 'value' => 12, 'basis' => 'paid'])->fee(1, 1999), '12% of 1999 = 239.88 -> 240');
        $this->assertSame(0, $p->fee(99999, 0));
        $this->assertSame(0, $p->fee(99999, -50));
        $this->assertSame(0, $p->fee(99999, null));
    }

    public function test_paid_basis_boundaries_0_and_100_percent(): void
    {
        $zero = $this->p(['type' => 'percent', 'value' => 0, 'basis' => 'paid'])->evaluate(self::START, 10000, 3000, 3000, self::START - self::H);
        $this->assertSame(0, $zero['fee_cents']);
        $this->assertSame(3000, $zero['refundable_cents']);
        $this->assertSame('free_cancellation', $zero['reason']);
        $all = $this->p(['type' => 'percent', 'value' => 100, 'basis' => 'paid'])->evaluate(self::START, 10000, 3000, 3000, self::START - self::H);
        $this->assertSame(3000, $all['fee_cents']);
        $this->assertSame(0, $all['refundable_cents']);
        $this->assertSame('late_fee_all', $all['reason']);
        // nothing paid -> nothing to refund, no fee, on either basis
        $none = $this->p(['type' => 'percent', 'value' => 50, 'basis' => 'paid'])->evaluate(self::START, 10000, 0, 0, self::START - self::H);
        $this->assertSame('nothing_paid', $none['reason']);
        $this->assertSame(0, $none['fee_cents']);
    }

    public function test_paid_basis_keeps_the_window_boundary(): void
    {
        $p = $this->p(['type' => 'percent', 'value' => 50, 'basis' => 'paid']);
        $this->assertSame(3000, $p->evaluate(self::START, 10000, 3000, 3000, self::START - 24 * self::H)['refundable_cents'], 'exactly at the boundary is free');
        $this->assertSame(1500, $p->evaluate(self::START, 10000, 3000, 3000, self::START - 24 * self::H + 1)['refundable_cents']);
    }

    public function test_fixed_fee_ignores_the_basis(): void
    {
        foreach (['total', 'paid'] as $basis) {
            $r = $this->p(['type' => 'fixed', 'value' => 700, 'basis' => $basis])->evaluate(self::START, 10000, 3000, 3000, self::START - self::H);
            $this->assertSame(700, $r['fee_cents']);
            $this->assertSame(2300, $r['refundable_cents']);
            $this->assertSame(0, $r['fee_percent']);
            $capped = $this->p(['type' => 'fixed', 'value' => 9000, 'basis' => $basis])->evaluate(self::START, 10000, 3000, 3000, self::START - self::H);
            $this->assertSame(3000, $capped['fee_cents']);
        }
    }

    public function test_salon_cancel_and_no_show_ignore_the_basis(): void
    {
        $p = $this->p(['type' => 'percent', 'value' => 50, 'basis' => 'paid']);
        $this->assertSame(3000, $p->evaluate(self::START, 10000, 3000, 3000, self::START - self::H, 'salon')['refundable_cents']);
        $this->assertSame(0, $p->evaluate(self::START, 10000, 3000, 3000, self::START - self::H, 'no_show')['refundable_cents']);
    }

    public function test_from_settings_reads_the_basis_and_defaults_unknown_values_to_total(): void
    {
        $row = fn (?string $basis) => (object) ['refunds_enabled' => 1, 'refund_window_hours' => 24, 'late_cancel_fee_type' => 'percent', 'late_cancel_fee_value' => 10, 'no_show_keeps_deposit' => 1, 'late_cancel_fee_basis' => $basis];
        $this->assertSame('paid', RefundPolicy::fromSettings($row('paid'))->feeBasis);
        $this->assertSame('total', RefundPolicy::fromSettings($row('total'))->feeBasis);
        $this->assertSame('total', RefundPolicy::fromSettings($row('garbage'))->feeBasis);
        $this->assertSame('total', RefundPolicy::fromSettings($row(null))->feeBasis);
    }
}

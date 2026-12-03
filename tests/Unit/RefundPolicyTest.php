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
        return new RefundPolicy($o['enabled'] ?? true, $o['window'] ?? 24, $o['type'] ?? 'none', $o['value'] ?? 0, $o['keep'] ?? true);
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
}

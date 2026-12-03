<?php

namespace Tests\Unit;

use App\Support\PaymentOptions;
use PHPUnit\Framework\TestCase;

/** Pure rules for which payment choices a client is offered. */
class PaymentOptionsTest extends TestCase
{
    public function test_cash_only_offers_only_cash_whatever_the_online_options(): void
    {
        foreach (PaymentOptions::ONLINE as $o) {
            $this->assertSame(['cash'], PaymentOptions::choices('cash_only', $o, 30, true));
        }
    }

    public function test_online_only_never_offers_cash(): void
    {
        $this->assertSame(['deposit'], PaymentOptions::choices('online_only', 'deposit_only', 30, true));
        $this->assertSame(['full'], PaymentOptions::choices('online_only', 'full_only', 30, true));
        $this->assertSame(['deposit', 'full'], PaymentOptions::choices('online_only', 'deposit_or_full', 30, true));
    }

    public function test_both_offers_cash_plus_the_online_options(): void
    {
        $this->assertSame(['cash', 'deposit'], PaymentOptions::choices('both', 'deposit_only', 30, true));
        $this->assertSame(['cash', 'full'], PaymentOptions::choices('both', 'full_only', 30, true));
        $this->assertSame(['cash', 'deposit', 'full'], PaymentOptions::choices('both', 'deposit_or_full', 30, true));
    }

    public function test_without_a_usable_gateway_everything_falls_back_to_cash(): void
    {
        foreach (['online_only', 'both'] as $m) {
            foreach (PaymentOptions::ONLINE as $o) {
                $this->assertSame(['cash'], PaymentOptions::choices($m, $o, 30, false));
            }
        }
    }

    public function test_full_only_ignores_the_deposit_percent(): void
    {
        $this->assertSame(['cash', 'full'], PaymentOptions::choices('both', 'full_only', 0, true));
        $this->assertSame(['full'], PaymentOptions::choices('online_only', 'full_only', 99, true));
    }

    public function test_a_deposit_outside_1_to_99_is_never_offered(): void
    {
        $this->assertSame(['cash'], PaymentOptions::choices('both', 'deposit_only', 0, true));
        $this->assertSame(['cash'], PaymentOptions::choices('both', 'deposit_only', 100, true));
        $this->assertSame(['cash', 'full'], PaymentOptions::choices('both', 'deposit_or_full', 0, true));
        $this->assertSame(['cash', 'deposit'], PaymentOptions::choices('both', 'deposit_only', 1, true));
        $this->assertSame(['cash', 'deposit'], PaymentOptions::choices('both', 'deposit_only', 99, true));
    }

    public function test_unknown_values_are_treated_as_cash(): void
    {
        $this->assertSame(['cash'], PaymentOptions::choices('whatever', 'deposit_only', 30, true));
    }

    public function test_amount_due_is_computed_from_the_total(): void
    {
        $this->assertSame(0, PaymentOptions::amountDue('cash', 3000, 30));
        $this->assertSame(900, PaymentOptions::amountDue('deposit', 3000, 30));
        $this->assertSame(3000, PaymentOptions::amountDue('full', 3000, 30));
        $this->assertSame(3000, PaymentOptions::amountDue('full', 3000, 0));
        $this->assertSame(3, PaymentOptions::amountDue('deposit', 5, 50), '2.5 cents rounds half up');
        $this->assertSame(0, PaymentOptions::amountDue('full', -5, 30));
    }

    public function test_helpers(): void
    {
        $this->assertTrue(PaymentOptions::includesDeposit('deposit_only'));
        $this->assertTrue(PaymentOptions::includesDeposit('deposit_or_full'));
        $this->assertFalse(PaymentOptions::includesDeposit('full_only'));
        $this->assertTrue(PaymentOptions::onlineWanted('both'));
        $this->assertTrue(PaymentOptions::onlineWanted('online_only'));
        $this->assertFalse(PaymentOptions::onlineWanted('cash_only'));
    }
}

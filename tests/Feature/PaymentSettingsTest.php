<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\SalonSettings;
use App\Support\RefundPolicy;
use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Models\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\FakeOnlinePayments;
use Tests\Support\MakesSalon;
use Tests\TestCase;

/** Accepted payment methods + online options (settings, public wizard, server-side enforcement) and the late-cancel fee basis. */
class PaymentSettingsTest extends TestCase
{
    use MakesSalon, RefreshDatabase;

    private FakeOnlinePayments $ops;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-06-01 12:00:00', 'UTC'));
        $this->makeSalon('America/New_York', ['deposit_percent' => 30, 'refund_window_hours' => 24, 'late_cancel_fee_type' => 'percent', 'late_cancel_fee_value' => 50]);
        $this->ops = $this->fakeGateway();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function configure(string $methods, string $options = 'deposit_only', int $pct = 30): void
    {
        SalonSettings::for($this->org)->update(['payment_methods' => $methods, 'online_options' => $options, 'deposit_percent' => $pct]);
    }

    private function book(array $extra = [], string $date = '2026-06-08', string $time = '10:00'): \Illuminate\Testing\TestResponse
    {
        return $this->post('/s/'.$this->org->slug.'/book', $extra + [
            'services' => [$this->cut->id], 'staff' => (string) $this->maya->id, 'date' => $date, 'time' => $time, 'name' => 'Sofia', 'phone' => '+1 202 555 0114',
            'email' => 'sofia@example.test', 'provider' => 'stripe',
        ]);
    }

    private function pay(Appointment $a): void
    {
        $op = OnlinePayment::withoutGlobalScopes()->where('payable_id', $a->id)->firstOrFail();
        $this->ops->markSucceeded($op, 'pi_test_'.$op->id);
    }

    private function settingsPayload(array $over = []): array
    {
        return $over + ['name' => 'Bella Studio', 'slug' => 'bella-pay', 'locale' => 'en_US', 'currency' => 'USD', 'timezone' => 'America/New_York', 'slot_step' => 15, 'lead_hours' => 2, 'max_days' => 60,
            'buffer_minutes' => 0, 'refund_window_hours' => 24, 'late_cancel_fee_type' => 'none', 'refunds_enabled' => 1, 'public_enabled' => 1, 'no_show_keeps_deposit' => 1,
            'payment_methods' => 'both', 'online_options' => 'deposit_only', 'deposit_percent' => 30];
    }

    // ---- public wizard rendering ----

    public function test_default_salon_offers_cash_or_deposit(): void
    {
        $html = $this->get('/s/'.$this->org->slug)->assertOk()->getContent();
        $this->assertStringContainsString('name="payment_choice" value="cash"', $html);
        $this->assertStringContainsString('name="payment_choice" value="deposit"', $html);
        $this->assertStringNotContainsString('name="payment_choice" value="full"', $html);
    }

    public function test_cash_only_shows_no_payment_choice_and_confirms_at_the_salon(): void
    {
        $this->configure('cash_only', 'deposit_or_full');
        $html = $this->get('/s/'.$this->org->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<input type="hidden" name="payment_choice" value="cash">', $html);
        $this->assertStringNotContainsString('type="radio" name="payment_choice"', $html);
        $this->assertStringContainsString('You pay when you visit', $html);
        $this->assertStringNotContainsString('id="prov"', $html);

        $this->book()->assertRedirect();
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('confirmed', $a->status);
        $this->assertSame('cash', $a->payment_mode);
        $this->assertSame(0, $a->deposit_cents);
        $this->assertSame(0, OnlinePayment::withoutGlobalScopes()->count());
    }

    public function test_online_only_with_deposit_has_no_cash_choice(): void
    {
        $this->configure('online_only', 'deposit_only');
        $html = $this->get('/s/'.$this->org->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<input type="hidden" name="payment_choice" value="deposit">', $html);
        $this->assertStringNotContainsString('value="cash"', $html);
        $this->assertStringContainsString('id="prov"', $html);
    }

    public function test_online_only_deposit_or_full_lets_the_client_choose_between_the_two(): void
    {
        $this->configure('online_only', 'deposit_or_full');
        $html = $this->get('/s/'.$this->org->slug)->assertOk()->getContent();
        $this->assertStringContainsString('type="radio" name="payment_choice" value="deposit"', $html);
        $this->assertStringContainsString('type="radio" name="payment_choice" value="full"', $html);
        $this->assertStringNotContainsString('name="payment_choice" value="cash"', $html);
    }

    public function test_both_with_deposit_or_full_shows_three_choices(): void
    {
        $this->configure('both', 'deposit_or_full');
        $html = $this->get('/s/'.$this->org->slug)->assertOk()->getContent();
        foreach (['cash', 'deposit', 'full'] as $c) {
            $this->assertStringContainsString('type="radio" name="payment_choice" value="'.$c.'"', $html);
        }
    }

    public function test_full_only_shows_pay_in_full_and_ignores_the_percent(): void
    {
        $this->configure('both', 'full_only', 30);
        $html = $this->get('/s/'.$this->org->slug)->assertOk()->getContent();
        $this->assertStringContainsString('name="payment_choice" value="full"', $html);
        $this->assertStringNotContainsString('name="payment_choice" value="deposit"', $html);
    }

    public function test_online_selected_without_a_gateway_falls_back_to_cash_only_everywhere(): void
    {
        PaymentGateway::withoutGlobalScopes()->delete();
        foreach (['online_only', 'both'] as $m) {
            $this->configure($m, 'deposit_or_full');
            $html = $this->get('/s/'.$this->org->slug)->assertOk()->getContent();
            $this->assertStringContainsString('<input type="hidden" name="payment_choice" value="cash">', $html);
            $this->assertStringNotContainsString('value="deposit"', $html);
            $this->assertStringNotContainsString('value="full"', $html);
            $this->book(['payment_choice' => 'deposit'])->assertSessionHasErrors('payment_choice');
            $this->book(['payment_mode' => 'online'])->assertSessionHasErrors('payment_choice');
            $this->assertSame(0, Appointment::withoutGlobalScopes()->count());
        }
        // cash is still accepted so the salon keeps taking bookings
        $this->book(['payment_choice' => 'cash'])->assertRedirect();
        $this->assertSame('confirmed', Appointment::withoutGlobalScopes()->firstOrFail()->status);
    }

    public function test_pkr_salon_falls_back_to_cash_even_with_online_only(): void
    {
        $this->configure('online_only', 'deposit_or_full');
        $this->org->update(['currency' => 'PKR']);
        $html = $this->get('/s/'.$this->org->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<input type="hidden" name="payment_choice" value="cash">', $html);
        $this->book(['payment_choice' => 'full'])->assertSessionHasErrors('payment_choice');
        $this->assertSame(0, Appointment::withoutGlobalScopes()->count());
    }

    // ---- server-side enforcement ----

    public function test_forged_posts_cannot_pick_a_disallowed_method_or_kind(): void
    {
        $this->configure('both', 'deposit_only');
        $this->book(['payment_choice' => 'full'])->assertSessionHasErrors('payment_choice');
        $this->book(['payment_choice' => 'bogus'])->assertSessionHasErrors('payment_choice');
        $this->configure('cash_only');
        $this->book(['payment_choice' => 'deposit'])->assertSessionHasErrors('payment_choice');
        $this->book(['payment_mode' => 'online'])->assertSessionHasErrors('payment_choice');
        $this->configure('online_only', 'full_only');
        $this->book(['payment_choice' => 'cash'])->assertSessionHasErrors('payment_choice');
        $this->book(['payment_mode' => 'cash'])->assertSessionHasErrors('payment_choice');
        $this->book(['payment_choice' => 'deposit'])->assertSessionHasErrors('payment_choice');
        $this->assertSame(0, Appointment::withoutGlobalScopes()->count());
    }

    public function test_a_forged_amount_is_ignored_the_amount_is_computed_server_side(): void
    {
        $this->configure('both', 'deposit_only', 30);
        $this->book(['payment_choice' => 'deposit', 'deposit_cents' => 1, 'amount' => 1, 'total_cents' => 1, 'deposit_percent' => 1])->assertRedirectContains('https://pay.example.test/checkout/');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(3000, $a->total_cents);
        $this->assertSame(900, $a->deposit_cents);
        $this->assertSame(900, OnlinePayment::withoutGlobalScopes()->firstOrFail()->amount_cents);
    }

    public function test_legacy_payment_mode_online_maps_to_the_allowed_online_option(): void
    {
        $this->configure('both', 'full_only');
        $this->book(['payment_mode' => 'online'])->assertRedirectContains('https://pay.example.test/checkout/');
        $this->assertSame(3000, Appointment::withoutGlobalScopes()->firstOrFail()->deposit_cents);
    }

    public function test_missing_choice_is_an_error_when_there_is_more_than_one_option(): void
    {
        $this->configure('both', 'deposit_only');
        $this->book()->assertSessionHasErrors('payment_choice');
        $this->configure('cash_only');
        $this->book()->assertRedirect(); // only one possible choice
        $this->assertSame(1, Appointment::withoutGlobalScopes()->count());
    }

    public function test_cash_bookings_never_require_a_deposit(): void
    {
        $this->configure('both', 'deposit_or_full');
        $this->book(['payment_choice' => 'cash'])->assertRedirect();
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('confirmed', $a->status);
        $this->assertSame(0, $a->deposit_cents);
        $this->assertNull($a->hold_expires_at);
    }

    // ---- online full payment ----

    public function test_full_payment_holds_the_slot_charges_the_total_and_leaves_no_balance(): void
    {
        $this->configure('online_only', 'deposit_or_full', 30);
        $this->book(['payment_choice' => 'full'])->assertRedirectContains('https://pay.example.test/checkout/');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('pending_payment', $a->status);
        $this->assertTrue($a->hold_expires_at->equalTo(now()->addMinutes(15)));
        $this->assertSame(3000, $a->deposit_cents);
        $this->assertTrue($a->isFullOnline());
        $this->assertSame(3000, OnlinePayment::withoutGlobalScopes()->firstOrFail()->amount_cents);

        $this->pay($a);
        $a = $a->fresh()->load('payments');
        $this->assertSame('confirmed', $a->status);
        $this->assertSame('full', $a->payments->first()->kind);
        $this->assertSame(3000, $a->paidCents());
        $this->assertSame(0, $a->balanceCents());
    }

    public function test_deposit_choice_with_deposit_or_full_still_records_a_deposit(): void
    {
        $this->configure('both', 'deposit_or_full', 30);
        $this->book(['payment_choice' => 'deposit']);
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->pay($a);
        $a = $a->fresh()->load('payments');
        $this->assertSame('deposit', $a->payments->first()->kind);
        $this->assertSame(2100, $a->balanceCents());
        $this->assertFalse($a->isFullOnline());
    }

    public function test_unpaid_full_payment_hold_expires_like_a_deposit_hold(): void
    {
        $this->configure('online_only', 'full_only');
        $this->book(['payment_choice' => 'full']);
        Carbon::setTestNow(now()->addMinutes(16));
        $this->assertSame(1, app(\App\Services\Booking::class)->expireHolds());
        $this->assertSame('expired', Appointment::withoutGlobalScopes()->firstOrFail()->status);
    }

    public function test_calendar_tooltip_and_pages_show_full_payment(): void
    {
        $this->configure('online_only', 'full_only');
        $this->book(['payment_choice' => 'full']);
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->actingAs($this->owner);
        $e = $this->getJson('/calendar/events?from=2026-06-08&to=2026-06-14')->assertOk()->json('events.0');
        $this->assertSame('Online', $e['mode']);
        $this->assertTrue($e['deposit']['full']);
        $this->assertSame('Full payment', $e['deposit']['title']);
        $this->assertSame('Payment pending', $e['deposit']['label']);
        $this->assertFalse($e['deposit']['paid']);

        $this->pay($a);
        $e = $this->getJson('/calendar/events?from=2026-06-08&to=2026-06-14')->json('events.0');
        $this->assertSame('Paid in full', $e['deposit']['label']);
        $this->assertTrue($e['deposit']['paid']);
        $this->assertSame('$0.00', $e['balance']);

        $this->get('/appointments/'.$a->id)->assertOk()->assertSee('Online (paid in full)')->assertSee('Online payment (in full)');
        $this->get('/appointments')->assertOk()->assertSee('Online (paid in full)');
        $this->get('/a/'.$a->token)->assertOk()->assertSee('Paid online (in full)')->assertDontSee('Due at the salon');
        $this->get('/export/appointments?format=csv&period=all')->assertOk();
    }

    public function test_confirmation_email_for_a_full_payment_has_no_balance_line(): void
    {
        $this->configure('online_only', 'full_only');
        $this->book(['payment_choice' => 'full']);
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->pay($a);
        $html = (string) \App\Mail\SalonMail::bookedForClient($a->fresh()->load('staff', 'organization', 'lines', 'payments'))->render();
        $this->assertStringContainsString('Paid online (in full)', $html);
        $this->assertStringNotContainsString('Due at the salon', $html);
    }

    // ---- settings ----

    public function test_settings_save_methods_options_and_percent(): void
    {
        $this->actingAs($this->owner);
        $this->put('/settings', $this->settingsPayload(['payment_methods' => 'online_only', 'online_options' => 'deposit_or_full', 'deposit_percent' => 40]))->assertRedirect('/settings');
        $s = SalonSettings::for($this->org->fresh());
        $this->assertSame('online_only', $s->payment_methods);
        $this->assertSame('deposit_or_full', $s->online_options);
        $this->assertSame(40, $s->deposit_percent);
    }

    public function test_deposit_percent_is_required_and_1_to_99_when_a_deposit_option_is_online(): void
    {
        $this->actingAs($this->owner);
        foreach (['deposit_only', 'deposit_or_full'] as $o) {
            foreach (['both', 'online_only'] as $m) {
                $p = $this->settingsPayload(['payment_methods' => $m, 'online_options' => $o]);
                $this->put('/settings', array_diff_key($p, ['deposit_percent' => 1]))->assertSessionHasErrors('deposit_percent');
                $this->put('/settings', ['deposit_percent' => '0'] + $p)->assertSessionHasErrors('deposit_percent');
                $this->put('/settings', ['deposit_percent' => '100'] + $p)->assertSessionHasErrors('deposit_percent');
                $this->put('/settings', ['deposit_percent' => '-5'] + $p)->assertSessionHasErrors('deposit_percent');
                $this->put('/settings', ['deposit_percent' => '12.5'] + $p)->assertSessionHasErrors('deposit_percent');
                $this->put('/settings', ['deposit_percent' => '1'] + $p)->assertSessionDoesntHaveErrors();
                $this->put('/settings', ['deposit_percent' => '99'] + $p)->assertSessionDoesntHaveErrors();
            }
        }
        $this->assertSame(99, SalonSettings::for($this->org->fresh())->deposit_percent);
    }

    public function test_deposit_percent_is_ignored_for_full_only_and_for_cash_only(): void
    {
        $this->actingAs($this->owner);
        SalonSettings::for($this->org)->update(['deposit_percent' => 30]);
        $this->put('/settings', $this->settingsPayload(['online_options' => 'full_only', 'deposit_percent' => '150']))->assertSessionDoesntHaveErrors();
        $s = SalonSettings::for($this->org->fresh());
        $this->assertSame('full_only', $s->online_options);
        $this->assertSame(30, $s->deposit_percent, 'an out-of-range value is not stored when it is not used');
        $this->put('/settings', array_diff_key($this->settingsPayload(['online_options' => 'full_only']), ['deposit_percent' => 1]))->assertSessionDoesntHaveErrors();
        $this->put('/settings', array_diff_key($this->settingsPayload(['payment_methods' => 'cash_only']), ['deposit_percent' => 1]))->assertSessionDoesntHaveErrors();
        $this->assertSame('cash_only', SalonSettings::for($this->org->fresh())->payment_methods);
    }

    public function test_invalid_methods_and_options_are_rejected(): void
    {
        $this->actingAs($this->owner);
        $this->put('/settings', $this->settingsPayload(['payment_methods' => 'bitcoin']))->assertSessionHasErrors('payment_methods');
        $this->put('/settings', $this->settingsPayload(['online_options' => 'half']))->assertSessionHasErrors('online_options');
        $this->put('/settings', $this->settingsPayload(['late_cancel_fee_basis' => 'whatever']))->assertSessionHasErrors('late_cancel_fee_basis');
    }

    public function test_settings_page_warns_when_online_is_selected_but_no_gateway_is_connected(): void
    {
        $this->actingAs($this->owner);
        $this->configure('both');
        $this->get('/settings')->assertOk()->assertDontSee('no payment provider is connected');
        PaymentGateway::withoutGlobalScopes()->delete();
        $this->get('/settings')->assertOk()->assertSee('no payment provider is connected')->assertSee('Accepted payment methods')->assertSee('Charge the late-cancel percentage on:');
        $this->org->update(['currency' => 'PKR']);
        $this->actingAs($this->owner->fresh())->get('/settings')->assertOk()->assertSee('it is not available for PKR');
    }

    // ---- late-cancel fee basis ----

    public function test_settings_save_the_fee_basis_and_default_is_total(): void
    {
        $this->actingAs($this->owner);
        $this->assertSame('total', SalonSettings::for($this->org)->late_cancel_fee_basis);
        $this->put('/settings', $this->settingsPayload(['late_cancel_fee_type' => 'percent', 'late_cancel_fee_percent' => 50, 'late_cancel_fee_basis' => 'paid']))->assertSessionDoesntHaveErrors();
        $s = SalonSettings::for($this->org->fresh());
        $this->assertSame('paid', $s->late_cancel_fee_basis);
        $this->assertSame(50, $s->late_cancel_fee_value);
        $this->put('/settings', $this->settingsPayload(['late_cancel_fee_type' => 'percent', 'late_cancel_fee_percent' => 50]))->assertSessionDoesntHaveErrors();
        $this->assertSame('paid', SalonSettings::for($this->org->fresh())->late_cancel_fee_basis, 'an omitted basis keeps the stored one');
    }

    public function test_late_client_cancel_on_the_total_basis_is_capped_at_the_deposit(): void
    {
        $this->book(['payment_choice' => 'deposit'], '2026-06-02');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->pay($a);
        Carbon::setTestNow(Carbon::parse('2026-06-02 08:00:00', 'UTC'));
        // 50% of the 30.00 total = 15.00 but only 9.00 was paid
        $this->get('/a/'.$a->token)->assertOk()->assertSee('Late cancellation');
        $this->post('/a/'.$a->token.'/cancel');
        $a = $a->fresh()->load('payments');
        $this->assertSame(900, $a->paidCents());
        $this->assertNull($a->payments->firstWhere('kind', 'refund'));
    }

    public function test_late_client_cancel_on_the_paid_basis_takes_a_share_of_the_deposit(): void
    {
        SalonSettings::for($this->org)->update(['late_cancel_fee_basis' => 'paid']);
        $this->book(['payment_choice' => 'deposit'], '2026-06-02');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->pay($a);
        Carbon::setTestNow(Carbon::parse('2026-06-02 08:00:00', 'UTC'));
        // 50% of the 9.00 paid = 4.50 fee, 4.50 back
        $this->get('/a/'.$a->token)->assertOk()->assertSee('50% of the amount you paid')->assertSee('$4.50');
        $this->post('/a/'.$a->token.'/cancel');
        $a = $a->fresh()->load('payments');
        $this->assertSame(450, $a->payments->firstWhere('kind', 'refund')->amount_cents);
        $this->assertSame(450, $a->paidCents());
    }

    public function test_paid_basis_after_a_full_payment_uses_the_whole_amount_paid(): void
    {
        SalonSettings::for($this->org)->update(['late_cancel_fee_basis' => 'paid', 'late_cancel_fee_value' => 10]);
        $this->configure('online_only', 'full_only');
        $this->book(['payment_choice' => 'full'], '2026-06-02');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->pay($a);
        Carbon::setTestNow(Carbon::parse('2026-06-02 08:00:00', 'UTC'));
        $this->post('/a/'.$a->token.'/cancel');
        $a = $a->fresh()->load('payments');
        $this->assertSame(2700, $a->payments->firstWhere('kind', 'refund')->amount_cents, '10% of 30.00 = 3.00 fee');
        $this->assertSame(300, $a->paidCents());
    }

    public function test_public_page_policy_mentions_the_basis(): void
    {
        $this->get('/s/'.$this->org->slug)->assertOk()->assertSee('Late cancellation fee: 50% of the appointment total, never more than you paid.');
        SalonSettings::for($this->org)->update(['late_cancel_fee_basis' => 'paid']);
        $this->get('/s/'.$this->org->slug)->assertOk()->assertSee('Late cancellation fee: 50% of the amount you paid.');
    }

    public function test_refund_policy_describe_texts(): void
    {
        $money = fn (int $c) => number_format($c / 100, 2);
        $ev = fn (array $o) => RefundPolicy::describe((new RefundPolicy(true, 24, $o['type'], $o['value'], true, $o['basis']))->evaluate(2_000_000_000, 10000, 3000, 3000, 2_000_000_000 - 3600), $money);
        $this->assertStringContainsString('50% of the amount you paid', $ev(['type' => 'percent', 'value' => 50, 'basis' => 'paid']));
        $this->assertStringContainsString('20% of the appointment total', $ev(['type' => 'percent', 'value' => 20, 'basis' => 'total']));
        $this->assertStringNotContainsString('%', $ev(['type' => 'fixed', 'value' => 700, 'basis' => 'paid']));
    }
}

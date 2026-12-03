<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\SalonSettings;
use App\Services\Booking;
use Axcore\CoreSaas\Models\OnlinePayment;
use Axcore\CoreSaas\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\FakeOnlinePayments;
use Tests\Support\MakesSalon;
use Tests\TestCase;

/** Deposit payments, confirmation on payment, expiry, and refunds on cancellation (gateway faked: no network). */
class OnlinePaymentTest extends TestCase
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

    private function book(string $date = '2026-06-08', string $time = '10:00', string $mode = 'online'): \Illuminate\Testing\TestResponse
    {
        return $this->post('/s/'.$this->org->slug.'/book', [
            'services' => [$this->cut->id], 'staff' => (string) $this->maya->id, 'date' => $date, 'time' => $time, 'name' => 'Sofia', 'phone' => '+1 202 555 0114',
            'email' => 'sofia@example.test', 'payment_mode' => $mode, 'provider' => 'stripe',
        ]);
    }

    private function payDeposit(Appointment $a): OnlinePayment
    {
        $op = OnlinePayment::withoutGlobalScopes()->where('payable_id', $a->id)->firstOrFail();
        $this->ops->markSucceeded($op, 'pi_test_'.$op->id);

        return $op->fresh();
    }

    public function test_online_booking_starts_a_payment_and_holds_the_slot(): void
    {
        $r = $this->book();
        $r->assertRedirectContains('https://pay.example.test/checkout/');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('pending_payment', $a->status);
        $this->assertSame(900, $a->deposit_cents);
        $op = OnlinePayment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(900, $op->amount_cents);
        $this->assertSame('USD', $op->currency);
        $this->assertSame(Appointment::class, $op->payable_type);
    }

    public function test_payment_succeeded_confirms_and_books_payment_and_ledger(): void
    {
        $this->book();
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->payDeposit($a);

        $a = $a->fresh()->load('payments');
        $this->assertSame('confirmed', $a->status);
        $this->assertNull($a->hold_expires_at);
        $this->assertCount(1, $a->payments);
        $p = $a->payments->first();
        $this->assertSame('deposit', $p->kind);
        $this->assertSame('online', $p->method);
        $this->assertSame(900, $p->amount_cents);
        $this->assertNotNull($p->online_payment_id);
        $this->assertNotNull($p->transaction_id);
        $tx = Transaction::findOrFail($p->transaction_id);
        $this->assertSame('credit', $tx->direction);
        $this->assertSame(900, (int) $tx->amount_cents);
        $this->assertSame(900, $a->paidCents());
        $this->assertSame(2100, $a->balanceCents());
        $this->assertSame(900, $a->onlinePaidCents());
    }

    public function test_full_payment_option_records_a_full_payment_with_no_balance(): void
    {
        SalonSettings::for($this->org)->update(['online_options' => 'full_only']);
        $this->book();
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->payDeposit($a);
        $this->assertSame('full', $a->fresh()->payments->first()->kind);
        $this->assertSame(0, $a->fresh()->balanceCents());
    }

    public function test_succeeded_event_is_idempotent(): void
    {
        $this->book();
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $op = $this->payDeposit($a);
        $this->ops->markSucceeded($op->fresh());
        $this->assertSame(1, Payment::withoutGlobalScopes()->where('appointment_id', $a->id)->count());
    }

    public function test_unpaid_hold_expires_and_late_payment_recovers_if_slot_is_free(): void
    {
        $this->book();
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        Carbon::setTestNow(now()->addMinutes(20));
        app(Booking::class)->expireHolds();
        $this->assertSame('expired', $a->fresh()->status);

        $this->payDeposit($a); // paid after the hold ran out, nobody took the slot
        $this->assertSame('confirmed', $a->fresh()->status);
    }

    public function test_late_payment_after_slot_was_taken_is_refunded(): void
    {
        $this->book();
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        Carbon::setTestNow(now()->addMinutes(20));
        app(Booking::class)->expireHolds();
        app(Booking::class)->create($this->org, ['service_ids' => [$this->cut->id], 'staff_id' => $this->maya->id, 'date' => '2026-06-08', 'time' => '10:00', 'name' => 'Other', 'phone' => '+1 202 555 0999', 'payment_mode' => 'cash']);

        $this->payDeposit($a);
        $a = $a->fresh()->load('payments');
        $this->assertSame('expired', $a->status, 'never confirmed');
        $this->assertSame(0, $a->paidCents(), 'deposit refunded automatically');
        $this->assertTrue($a->payments->contains(fn ($p) => $p->kind === 'refund' && $p->amount_cents === 900));
    }

    public function test_client_cancel_before_window_refunds_online_deposit_in_full(): void
    {
        $this->book('2026-06-08');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->payDeposit($a);

        $page = $this->get('/a/'.$a->token);
        $page->assertOk()->assertSee('Free cancellation')->assertSee('$9.00');

        $this->post('/a/'.$a->token.'/cancel')->assertRedirect('/a/'.$a->token);
        $a = $a->fresh()->load('payments');
        $this->assertSame('cancelled', $a->status);
        $this->assertSame('client', $a->cancelled_by);
        $this->assertSame(0, $a->paidCents());
        $this->assertSame(0, $a->refund_due_cents);
        $refund = $a->payments->firstWhere('kind', 'refund');
        $this->assertSame(900, $refund->amount_cents);
        $this->assertSame('online', $refund->method);
        $this->assertSame('debit', Transaction::findOrFail($refund->transaction_id)->direction);
        $this->assertSame(900, OnlinePayment::withoutGlobalScopes()->first()->refunded_cents);
    }

    public function test_client_cancel_inside_window_keeps_the_late_fee(): void
    {
        // appointment 2026-06-02 10:00 EDT = 14:00 UTC; now is 2026-06-01 12:00 UTC -> 26 hours ahead: free. Move "now" to 10 hours ahead.
        $this->book('2026-06-02', '10:00');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        Carbon::setTestNow(Carbon::parse('2026-06-02 04:00:00', 'UTC'));
        $this->payDeposit($a);
        // 50% of total 3000 = 1500 fee, capped at the 900 paid -> nothing refunded
        $this->get('/a/'.$a->token)->assertOk()->assertSee('Late cancellation');
        $this->post('/a/'.$a->token.'/cancel');
        $a = $a->fresh()->load('payments');
        $this->assertSame('cancelled', $a->status);
        $this->assertSame(900, $a->paidCents(), 'the deposit is kept');
        $this->assertNull($a->payments->firstWhere('kind', 'refund'));
    }

    public function test_partial_fee_refunds_the_rest(): void
    {
        SalonSettings::for($this->org)->update(['late_cancel_fee_type' => 'fixed', 'late_cancel_fee_value' => 400]);
        $this->book('2026-06-02', '10:00');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->payDeposit($a);
        Carbon::setTestNow(Carbon::parse('2026-06-02 08:00:00', 'UTC'));
        $this->post('/a/'.$a->token.'/cancel');
        $a = $a->fresh()->load('payments');
        $this->assertSame(500, ($a->payments->firstWhere('kind', 'refund'))->amount_cents);
        $this->assertSame(400, $a->paidCents());
    }

    public function test_cash_paid_amounts_are_flagged_refund_due_in_person_never_auto(): void
    {
        $this->book('2026-06-08', '10:00', 'cash');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('confirmed', $a->status);
        // The salon records 10.00 cash received in advance.
        $owner = $this->owner;
        $this->actingAs($owner)->post('/appointments/'.$a->id.'/payments', ['amount' => '10', 'method' => 'cash'])->assertRedirect();
        auth()->logout();

        $this->post('/a/'.$a->token.'/cancel');
        $a = $a->fresh()->load('payments');
        $this->assertSame('cancelled', $a->status);
        $this->assertSame(1000, $a->refund_due_cents);
        $this->assertNull($a->payments->firstWhere('kind', 'refund'), 'no automatic refund of cash');
        $this->assertSame(0, OnlinePayment::withoutGlobalScopes()->count());

        // The salon hands the cash back and records it.
        $this->actingAs($owner)->post('/appointments/'.$a->id.'/refund-settled')->assertRedirect();
        $a = $a->fresh()->load('payments');
        $this->assertSame(0, $a->refund_due_cents);
        $this->assertSame(1000, $a->payments->firstWhere('kind', 'refund')->amount_cents);
        $this->assertSame(0, $a->paidCents());
    }

    public function test_gateway_refund_failure_keeps_the_amount_visible_as_due(): void
    {
        $this->book('2026-06-08');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->payDeposit($a);
        $this->ops->gw->failRefund = true;
        $this->post('/a/'.$a->token.'/cancel')->assertRedirect();
        $a = $a->fresh();
        $this->assertSame('cancelled', $a->status);
        $this->assertSame(900, $a->refund_due_cents);
    }

    public function test_salon_cancel_with_full_refund_overrides_the_policy(): void
    {
        $this->book('2026-06-02', '10:00');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->payDeposit($a);
        Carbon::setTestNow(Carbon::parse('2026-06-02 08:00:00', 'UTC')); // inside the window
        $this->actingAs($this->owner)->post('/appointments/'.$a->id.'/cancel', ['mode' => 'full'])->assertRedirect();
        $a = $a->fresh()->load('payments');
        $this->assertSame('cancelled', $a->status);
        $this->assertSame('salon', $a->cancelled_by);
        $this->assertSame(0, $a->paidCents());
    }

    public function test_salon_cancel_with_custom_amount(): void
    {
        $this->book('2026-06-08');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->payDeposit($a);
        $this->actingAs($this->owner)->post('/appointments/'.$a->id.'/cancel', ['mode' => 'custom', 'custom_amount' => '4.00']);
        $a = $a->fresh()->load('payments');
        $this->assertSame(400, $a->payments->firstWhere('kind', 'refund')->amount_cents);
        $this->assertSame(500, $a->paidCents());
    }

    public function test_no_show_keeps_the_deposit_by_default(): void
    {
        $this->book('2026-06-02', '10:00');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->payDeposit($a);
        Carbon::setTestNow(Carbon::parse('2026-06-02 15:00:00', 'UTC'));
        $this->actingAs($this->owner)->post('/appointments/'.$a->id.'/no-show')->assertRedirect();
        $a = $a->fresh();
        $this->assertSame('no_show', $a->status);
        $this->assertSame(900, $a->paidCents());
    }

    public function test_no_show_can_refund_when_the_salon_chooses_so(): void
    {
        SalonSettings::for($this->org)->update(['no_show_keeps_deposit' => false]);
        $this->book('2026-06-02', '10:00');
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->payDeposit($a);
        Carbon::setTestNow(Carbon::parse('2026-06-02 15:00:00', 'UTC'));
        $this->actingAs($this->owner)->post('/appointments/'.$a->id.'/no-show');
        $this->assertSame(0, $a->fresh()->paidCents());
    }

    public function test_unconnected_gateway_hides_online_option_and_rejects_it(): void
    {
        \Axcore\CoreSaas\Models\PaymentGateway::withoutGlobalScopes()->delete();
        $this->get('/s/'.$this->org->slug)->assertOk()->assertDontSee('Pay online');
        $this->book()->assertSessionHasErrors('payment_choice');
        $this->assertSame(0, Appointment::withoutGlobalScopes()->count());
    }

    public function test_pkr_salon_is_cash_only(): void
    {
        $this->org->update(['currency' => 'PKR']);
        $this->get('/s/'.$this->org->slug)->assertOk()->assertDontSee('Pay online')->assertSee('Pay at the salon', false);
        $this->book()->assertSessionHasErrors('payment_choice');
    }

    public function test_payment_return_page_sends_client_to_their_appointment(): void
    {
        $this->book();
        $a = Appointment::withoutGlobalScopes()->firstOrFail();
        $op = OnlinePayment::withoutGlobalScopes()->firstOrFail();
        $this->get('/pay/cancel/'.$op->return_token)->assertRedirect('/s/'.$this->org->slug);
        $this->assertSame('expired', $a->fresh()->status, 'a cancelled checkout releases the slot at once');
    }

    public function test_expiry_command_runs(): void
    {
        $this->book();
        Carbon::setTestNow(now()->addMinutes(30));
        $this->artisan('salapp:expire-holds')->expectsOutputToContain('Expired 1')->assertSuccessful();
    }
}

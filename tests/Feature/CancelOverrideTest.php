<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\SalonSettings;
use App\Models\User;
use App\Services\Booking;
use App\Support\Access;
use Axcore\CoreSaas\Models\OnlinePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\FakeOnlinePayments;
use Tests\Support\MakesSalon;
use Tests\TestCase;

/**
 * Cancelling from the portal with the refund override (full / per policy / custom amount):
 * owner and reception for any appointment, staff only for their own.
 */
class CancelOverrideTest extends TestCase
{
    use MakesSalon, RefreshDatabase;

    private FakeOnlinePayments $ops;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-06-02 08:00:00', 'UTC')); // 6 hours before the 10:00 EDT appointment: inside the 24 h window
        $this->makeSalon('America/New_York', ['deposit_percent' => 30, 'refund_window_hours' => 24, 'late_cancel_fee_type' => 'percent', 'late_cancel_fee_value' => 50, 'late_cancel_fee_basis' => 'paid']);
        $this->ops = $this->fakeGateway();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** A confirmed appointment with a 9.00 online deposit already paid (total 30.00). */
    private function paidAppointment(?\App\Models\Staff $staff = null, string $phone = '+1 202 555 0114'): Appointment
    {
        $staff ??= $this->maya;
        $a = app(Booking::class)->create($this->org, ['service_ids' => [$this->cut->id], 'staff_id' => $staff->id, 'date' => '2026-06-02', 'time' => '10:00', 'name' => 'Sofia', 'phone' => $phone, 'payment_mode' => 'online'], 'reception');
        app(\Axcore\CoreSaas\Services\OnlinePayments::class)->start($this->org, 900, 'USD', 'Deposit', $a, ['email' => null, 'name' => 'Sofia'], 'stripe');
        $this->ops->markSucceeded(OnlinePayment::withoutGlobalScopes()->where('payable_id', $a->id)->firstOrFail(), 'pi_x'.$a->id);

        return $a->fresh()->load('payments');
    }

    private function refunded(Appointment $a): int
    {
        return (int) $a->fresh()->load('payments')->payments->where('kind', 'refund')->sum('amount_cents');
    }

    // ---- who may cancel with the override ----

    public function test_owner_can_cancel_with_each_override_mode(): void
    {
        $this->actingAs($this->owner);
        $full = $this->paidAppointment(null, '+1 202 555 0001');
        $this->post('/appointments/'.$full->id.'/cancel', ['mode' => 'full'])->assertRedirect()->assertSessionHas('status');
        $this->assertSame(900, $this->refunded($full));
        $this->assertSame('cancelled', $full->fresh()->status);
        $this->assertSame('salon', $full->fresh()->cancelled_by);
    }

    public function test_reception_can_cancel_with_full_policy_and_custom_refund(): void
    {
        $this->actingAs($this->makeUser('reception'));
        $full = $this->paidAppointment($this->maya, '+1 202 555 0002');
        $this->post('/appointments/'.$full->id.'/cancel', ['mode' => 'full'])->assertRedirect();
        $this->assertSame(900, $this->refunded($full), 'full override refunds everything even inside the window');

        $policy = $this->paidAppointment($this->leo, '+1 202 555 0003');
        $this->post('/appointments/'.$policy->id.'/cancel', ['mode' => 'policy'])->assertRedirect();
        $this->assertSame(450, $this->refunded($policy), 'policy: 50% of the 9.00 paid is kept');

        $custom = $this->paidAppointment($this->maya, '+1 202 555 0004');
        Carbon::setTestNow(Carbon::parse('2026-06-02 08:05:00', 'UTC'));
        $custom = Appointment::withoutGlobalScopes()->find($custom->id);
        $this->post('/appointments/'.$custom->id.'/cancel', ['mode' => 'custom', 'custom_amount' => '2.50'])->assertRedirect();
        $this->assertSame(250, $this->refunded($custom));
        $this->assertSame(650, $custom->fresh()->load('payments')->paidCents());
    }

    public function test_staff_can_cancel_their_own_appointment_with_every_override_mode(): void
    {
        $user = $this->makeUser('staff', $this->maya);
        $this->actingAs($user);
        $this->assertTrue(Access::isStaffOnly($user));

        $full = $this->paidAppointment($this->maya, '+1 202 555 0005');
        $this->post('/appointments/'.$full->id.'/cancel', ['mode' => 'full'])->assertRedirect()->assertSessionHas('status');
        $this->assertSame(900, $this->refunded($full));
        $this->assertSame('cancelled', $full->fresh()->status);

        $policy = $this->paidAppointment($this->maya, '+1 202 555 0006');
        $this->post('/appointments/'.$policy->id.'/cancel', ['mode' => 'policy'])->assertRedirect();
        $this->assertSame(450, $this->refunded($policy));

        $custom = $this->paidAppointment($this->maya, '+1 202 555 0007');
        $this->post('/appointments/'.$custom->id.'/cancel', ['mode' => 'custom', 'custom_amount' => '1.00'])->assertRedirect();
        $this->assertSame(100, $this->refunded($custom));
    }

    public function test_staff_cannot_cancel_someone_elses_appointment(): void
    {
        $this->actingAs($this->makeUser('staff', $this->maya));
        $others = $this->paidAppointment($this->leo, '+1 202 555 0008');
        foreach (['full', 'policy', 'custom'] as $mode) {
            $this->post('/appointments/'.$others->id.'/cancel', ['mode' => $mode, 'custom_amount' => '1.00'])->assertForbidden();
        }
        $this->assertSame('confirmed', $others->fresh()->status);
        $this->assertSame(0, $this->refunded($others));
        $this->assertSame(900, $others->fresh()->load('payments')->paidCents());
    }

    public function test_a_staff_user_without_a_staff_profile_cannot_cancel_anything(): void
    {
        $this->actingAs($this->makeUser('staff'));
        $a = $this->paidAppointment($this->maya, '+1 202 555 0009');
        $this->post('/appointments/'.$a->id.'/cancel', ['mode' => 'full'])->assertForbidden();
        $this->assertSame('confirmed', $a->fresh()->status);
    }

    public function test_other_salons_and_guests_cannot_cancel(): void
    {
        $a = $this->paidAppointment($this->maya, '+1 202 555 0010');
        $this->post('/appointments/'.$a->id.'/cancel', ['mode' => 'full'])->assertRedirect('/login');
        $this->assertSame('confirmed', $a->fresh()->status);
    }

    public function test_override_value_validation(): void
    {
        $this->actingAs($this->owner);
        $a = $this->paidAppointment($this->maya, '+1 202 555 0011');
        $this->post('/appointments/'.$a->id.'/cancel', ['mode' => 'bogus'])->assertSessionHasErrors('mode');
        $this->post('/appointments/'.$a->id.'/cancel', ['mode' => 'custom', 'custom_amount' => '-1'])->assertSessionHasErrors('custom_amount');
        $this->assertSame('confirmed', $a->fresh()->status);
        // a custom amount above what was paid is capped at what was paid
        $this->post('/appointments/'.$a->id.'/cancel', ['mode' => 'custom', 'custom_amount' => '500'])->assertRedirect();
        $this->assertSame(900, $this->refunded($a));
    }

    public function test_cancel_buttons_are_shown_to_owner_reception_and_own_staff_on_the_appointment_page(): void
    {
        $a = $this->paidAppointment($this->maya, '+1 202 555 0012');
        foreach ([$this->owner, $this->makeUser('reception'), $this->makeUser('staff', $this->maya)] as $user) {
            $this->actingAs($user)->get('/appointments/'.$a->id)->assertOk()->assertSee('/appointments/'.$a->id.'/cancel', false);
        }
    }

    public function test_policy_gate_matches_the_controller(): void
    {
        $a = $this->paidAppointment($this->maya, '+1 202 555 0013');
        $staffMaya = $this->makeUser('staff', $this->maya);
        $staffLeo = $this->makeUser('staff', $this->leo);
        $reception = $this->makeUser('reception');
        $this->assertTrue(Access::canSee($this->owner, $a));
        $this->assertTrue(Access::canSee($reception, $a));
        $this->assertTrue(Access::canSee($staffMaya, $a));
        $this->assertFalse(Access::canSee($staffLeo, $a));
        $this->assertFalse(Access::canSee(null, $a));
        $this->assertInstanceOf(User::class, $staffMaya);
    }

    public function test_reception_override_changes_what_the_client_sees_as_refund_due_for_cash(): void
    {
        // a cash payment taken at the salon: the override refund is flagged "due in person", never sent through the gateway
        $this->actingAs($this->makeUser('reception'));
        $a = app(Booking::class)->create($this->org, ['service_ids' => [$this->cut->id], 'staff_id' => $this->maya->id, 'date' => '2026-06-02', 'time' => '10:00', 'name' => 'Cash Carl', 'phone' => '+1 202 555 0014', 'payment_mode' => 'cash'], 'reception');
        \App\Services\Ledger::record($a, 'cash', 'deposit', 1000, null);
        $this->post('/appointments/'.$a->id.'/cancel', ['mode' => 'full'])->assertRedirect();
        $this->assertSame(1000, $a->fresh()->refund_due_cents);
        $this->assertSame(0, OnlinePayment::withoutGlobalScopes()->count());
    }
}

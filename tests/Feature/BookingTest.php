<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Staff;
use App\Models\StaffTimeOff;
use App\Services\Availability;
use App\Services\Booking;
use App\Support\SalonTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\MakesSalon;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use MakesSalon, RefreshDatabase;

    private string $monday = '2026-06-08'; // a Monday, New York is on EDT (UTC-4)

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-06-01 12:00:00', 'UTC'));
        $this->makeSalon('America/New_York');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function data(array $o = []): array
    {
        return $o + ['service_ids' => [$this->cut->id], 'staff_id' => $this->maya->id, 'date' => $this->monday, 'time' => '10:00', 'name' => 'Sofia', 'phone' => '+1 202 555 0114', 'email' => 'sofia@example.test', 'payment_mode' => 'cash', 'locale' => 'en_US'];
    }

    public function test_slots_follow_staff_hours_and_step(): void
    {
        $slots = (new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, $this->monday);
        $times = array_column($slots, 'time');
        $this->assertSame('09:00', $times[0]);
        $this->assertSame('17:30', end($times), 'a 30 minute service must end by 18:00');
        $this->assertCount(35, $times);
    }

    public function test_service_duration_limits_the_last_slot(): void
    {
        $times = array_column((new Availability($this->org))->slots(collect([$this->colour, $this->cut]), $this->maya->id, $this->monday), 'time');
        $this->assertSame('16:00', end($times), '90 + 30 = 120 minutes, so the last start is 16:00');
    }

    public function test_slot_step_setting(): void
    {
        \App\Models\SalonSettings::for($this->org)->update(['slot_step' => 30]);
        $times = array_column((new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, $this->monday), 'time');
        $this->assertCount(18, $times);
        $this->assertSame(['09:00', '09:30', '10:00'], array_slice($times, 0, 3));
    }

    public function test_booked_time_is_removed_and_double_booking_is_refused(): void
    {
        $booking = app(Booking::class);
        $a = $booking->create($this->org, $this->data());
        $this->assertSame('confirmed', $a->status);
        $this->assertSame('2026-06-08 14:00:00', $a->starts_at->format('Y-m-d H:i:s'), 'stored in UTC (EDT = UTC-4)');
        $this->assertSame('2026-06-08 14:30:00', $a->ends_at->format('Y-m-d H:i:s'));

        $times = array_column((new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, $this->monday), 'time');
        $this->assertNotContains('10:00', $times);
        $this->assertNotContains('09:45', $times, 'a 30 minute cut at 09:45 would overlap');
        $this->assertContains('09:30', $times);
        $this->assertContains('10:30', $times);

        $this->expectExceptionMessage('just taken');
        $booking->create($this->org, $this->data(['name' => 'Someone else', 'phone' => '+1 202 555 0000']));
    }

    public function test_overlapping_booking_with_different_duration_is_refused(): void
    {
        $booking = app(Booking::class);
        $booking->create($this->org, $this->data(['time' => '10:00', 'service_ids' => [$this->colour->id]])); // 10:00-11:30
        $this->expectException(\RuntimeException::class);
        $booking->create($this->org, $this->data(['time' => '11:00', 'phone' => '+1 202 555 0001']));
    }

    public function test_any_staff_picks_a_free_person(): void
    {
        $booking = app(Booking::class);
        $a = $booking->create($this->org, $this->data(['staff_id' => 'any']));
        $b = $booking->create($this->org, $this->data(['staff_id' => 'any', 'phone' => '+1 202 555 0002']));
        $this->assertNotSame($a->staff_id, $b->staff_id);
        $this->expectException(\RuntimeException::class);
        $booking->create($this->org, $this->data(['staff_id' => 'any', 'phone' => '+1 202 555 0003'])); // both busy
    }

    public function test_multiple_services_add_up_duration_and_price(): void
    {
        $a = app(Booking::class)->create($this->org, $this->data(['service_ids' => [$this->cut->id, $this->beard->id]]));
        $this->assertSame(4500, $a->total_cents);
        $this->assertSame(45, $a->durationMinutes());
        $this->assertCount(2, $a->lines);
        $this->assertSame(['Haircut', 'Beard trim'], $a->lines->pluck('name')->all());
    }

    public function test_per_staff_price_override_is_used(): void
    {
        $this->maya->services()->updateExistingPivot($this->cut->id, ['price_cents' => 4000]);
        $a = app(Booking::class)->create($this->org, $this->data());
        $this->assertSame(4000, $a->total_cents);
    }

    public function test_staff_must_perform_all_services_online(): void
    {
        $this->expectException(\RuntimeException::class);
        app(Booking::class)->create($this->org, $this->data(['staff_id' => $this->leo->id, 'service_ids' => [$this->colour->id]]));
    }

    public function test_days_off_remove_all_slots(): void
    {
        StaffTimeOff::create(['staff_id' => $this->maya->id, 'starts_on' => '2026-06-08', 'ends_on' => '2026-06-09', 'note' => 'Holiday']);
        $this->assertSame([], (new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, $this->monday));
        $this->expectException(\RuntimeException::class);
        app(Booking::class)->create($this->org, $this->data());
    }

    public function test_sunday_is_closed_by_default(): void
    {
        $this->assertSame([], (new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, '2026-06-14'));
    }

    public function test_lead_time_and_max_days(): void
    {
        \App\Models\SalonSettings::for($this->org)->update(['lead_hours' => 6, 'max_days' => 10]);
        // "now" is 2026-06-01 12:00 UTC = 08:00 EDT on Monday 1 June: with a 6 hour lead the first slot is 14:00 local.
        $times = array_column((new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, '2026-06-01'), 'time');
        $this->assertSame('14:00', $times[0]);
        $this->assertSame([], (new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, '2026-06-30'));

        $this->expectException(\RuntimeException::class);
        app(Booking::class)->create($this->org, $this->data(['date' => '2026-06-01', 'time' => '09:00']));
    }

    public function test_buffer_between_appointments(): void
    {
        \App\Models\SalonSettings::for($this->org)->update(['buffer_minutes' => 15]);
        app(Booking::class)->create($this->org, $this->data(['time' => '10:00'])); // 10:00-10:30
        $times = array_column((new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, $this->monday), 'time');
        $this->assertNotContains('10:30', $times);
        $this->assertNotContains('10:15', $times);
        $this->assertContains('10:45', $times);
        $this->assertNotContains('09:30', $times, 'a cut at 09:30 ends 10:00 and needs a 15 minute buffer');
        $this->assertContains('09:15', $times);
    }

    public function test_reception_can_book_outside_hours_but_not_over_another_booking(): void
    {
        $booking = app(Booking::class);
        $a = $booking->create($this->org, $this->data(['time' => '20:00']), 'reception');
        $this->assertSame('confirmed', $a->status);
        $this->expectException(\RuntimeException::class);
        $booking->create($this->org, $this->data(['time' => '20:15', 'phone' => '+1 202 555 0009']), 'reception');
    }

    public function test_online_deposit_booking_holds_the_slot_then_expires(): void
    {
        \App\Models\SalonSettings::for($this->org)->update(['deposit_percent' => 30]);
        $a = app(Booking::class)->create($this->org, $this->data(['payment_mode' => 'online']));
        $this->assertSame('pending_payment', $a->status);
        $this->assertSame(900, $a->deposit_cents, '30% of 3000');
        $this->assertTrue($a->hold_expires_at->equalTo(now()->addMinutes(15)));

        $times = array_column((new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, $this->monday), 'time');
        $this->assertNotContains('10:00', $times, 'the held slot is blocked');

        Carbon::setTestNow(now()->addMinutes(16));
        $this->assertSame(1, app(Booking::class)->expireHolds());
        $this->assertSame('expired', $a->fresh()->status);
        $times = array_column((new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, $this->monday), 'time');
        $this->assertContains('10:00', $times, 'released after the hold');
    }

    public function test_expired_hold_is_ignored_even_before_the_cron_runs(): void
    {
        \App\Models\SalonSettings::for($this->org)->update(['deposit_percent' => 50]);
        app(Booking::class)->create($this->org, $this->data(['payment_mode' => 'online']));
        Carbon::setTestNow(now()->addMinutes(20));
        $b = app(Booking::class)->create($this->org, $this->data(['phone' => '+1 202 555 0077', 'time' => '10:00']));
        $this->assertSame('confirmed', $b->status);
    }

    public function test_online_with_a_zero_deposit_falls_back_to_cash(): void
    {
        \App\Models\SalonSettings::for($this->org)->update(['deposit_percent' => 0]);
        $a = app(Booking::class)->create($this->org, $this->data(['payment_mode' => 'online']));
        $this->assertSame('cash', $a->payment_mode);
        $this->assertSame('confirmed', $a->status);
        $this->assertSame(0, $a->deposit_cents);
    }

    public function test_same_phone_is_the_same_client(): void
    {
        $booking = app(Booking::class);
        $a = $booking->create($this->org, $this->data());
        $b = $booking->create($this->org, $this->data(['time' => '12:00', 'phone' => '+1 (202) 555-0114', 'name' => 'Sofia M.']));
        $this->assertNotNull($a->client_id);
        $this->assertSame($a->client_id, $b->client_id);
    }

    public function test_dst_spring_forward_day_has_no_gap_slot_and_correct_utc(): void
    {
        // New York 2026-03-08 is a Sunday: give Maya hours that day around the 02:00 gap.
        $hours = $this->maya->working_hours;
        $hours['sun'] = [['01:00', '05:00']];
        $this->maya->update(['working_hours' => $hours]);
        Carbon::setTestNow(Carbon::parse('2026-03-01 12:00:00', 'UTC'));
        $times = array_column((new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, '2026-03-08'), 'time');
        $this->assertContains('01:00', $times);
        $this->assertNotContains('02:00', $times);
        $this->assertNotContains('02:30', $times);
        $this->assertContains('03:00', $times);
        $a = app(Booking::class)->create($this->org, $this->data(['date' => '2026-03-08', 'time' => '03:00']));
        $this->assertSame('2026-03-08 07:00:00', $a->starts_at->format('Y-m-d H:i:s'), '03:00 EDT = 07:00 UTC');
        $this->assertSame('03:00', $a->localStart()->format('H:i'));
    }

    public function test_dst_fall_back_day_keeps_wall_clock_times(): void
    {
        $hours = $this->maya->working_hours;
        $hours['sun'] = [['00:00', '04:00']];
        $this->maya->update(['working_hours' => $hours]);
        Carbon::setTestNow(Carbon::parse('2026-10-25 12:00:00', 'UTC'));
        $times = array_column((new Availability($this->org))->slots(collect([$this->cut]), $this->maya->id, '2026-11-01'), 'time');
        $this->assertContains('01:30', $times);
        $this->assertSame('00:00', $times[0]);
        $a = app(Booking::class)->create($this->org, $this->data(['date' => '2026-11-01', 'time' => '03:00']));
        $this->assertSame('2026-11-01 08:00:00', $a->starts_at->format('Y-m-d H:i:s'), '03:00 EST = 08:00 UTC');
    }

    public function test_tenant_isolation_of_slots(): void
    {
        $other = \Axcore\CoreSaas\Models\Organization::create(['name' => 'Other', 'slug' => 'other-'.uniqid(), 'currency' => 'USD']);
        \App\Models\SalonSettings::withoutGlobalScopes()->create(['organization_id' => $other->id, 'timezone' => 'UTC'] + \App\Models\SalonSettings::defaults());
        app(Booking::class)->create($this->org, $this->data());
        $this->assertSame(0, Appointment::withoutGlobalScopes()->where('organization_id', $other->id)->count());
        $this->assertSame([], (new Availability($other))->slots(collect([$this->cut]), 'any', $this->monday), 'another salon cannot see or use this salon\'s menu');
    }
}

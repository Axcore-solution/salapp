<?php

namespace Tests\Unit;

use App\Support\SalonTime;
use PHPUnit\Framework\TestCase;

/** Wall-clock to UTC conversion, including daylight saving transitions. */
class SalonTimeTest extends TestCase
{
    public function test_winter_and_summer_offsets(): void
    {
        $this->assertSame('2026-01-15 14:00', SalonTime::toUtcIn('2026-01-15', '09:00', 'America/New_York')->format('Y-m-d H:i'));
        $this->assertSame('2026-07-15 13:00', SalonTime::toUtcIn('2026-07-15', '09:00', 'America/New_York')->format('Y-m-d H:i'));
        $this->assertSame('2026-07-15 07:00', SalonTime::toUtcIn('2026-07-15', '09:00', 'Europe/Rome')->format('Y-m-d H:i'));
        $this->assertSame('2026-07-15 04:00', SalonTime::toUtcIn('2026-07-15', '09:00', 'Asia/Karachi')->format('Y-m-d H:i'));
    }

    public function test_spring_forward_gap_does_not_exist(): void
    {
        // US 2026-03-08: 02:00 jumps to 03:00. 02:30 never happens.
        $this->assertNull(SalonTime::toUtcIn('2026-03-08', '02:30', 'America/New_York'));
        $this->assertSame('2026-03-08 07:00', SalonTime::toUtcIn('2026-03-08', '03:00', 'America/New_York')->format('Y-m-d H:i'));
        // Europe 2026-03-29: 02:00 -> 03:00
        $this->assertNull(SalonTime::toUtcIn('2026-03-29', '02:15', 'Europe/Rome'));
    }

    public function test_fall_back_ambiguous_time_resolves_to_the_first_occurrence(): void
    {
        // US 2026-11-01: 01:30 happens twice (EDT then EST). We take the first (EDT, UTC-4).
        $this->assertSame('2026-11-01 05:30', SalonTime::toUtcIn('2026-11-01', '01:30', 'America/New_York')->format('Y-m-d H:i'));
    }

    public function test_day_lengths_across_dst(): void
    {
        $len = function (string $date, string $tz): float {
            $s = \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $date.' 00:00:00', $tz);
            $e = $s->copy()->addDay()->startOfDay();

            return $s->diffInHours($e);
        };
        $this->assertSame(23.0, $len('2026-03-08', 'America/New_York'));
        $this->assertSame(25.0, $len('2026-11-01', 'America/New_York'));
        $this->assertSame(24.0, $len('2026-05-01', 'America/New_York'));
    }

    public function test_day_key(): void
    {
        $this->assertSame('mon', SalonTime::dayKey(1));
        $this->assertSame('sun', SalonTime::dayKey(7));
    }

    public function test_invalid_input_returns_null(): void
    {
        $this->assertNull(SalonTime::toUtcIn('2026-13-45', '09:00', 'UTC'));
        $this->assertNull(SalonTime::toUtcIn('2026-01-01', '25:00', 'UTC'));
    }
}

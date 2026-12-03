<?php

namespace App\Support;

use App\Models\SalonSettings;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Support\Carbon;

/**
 * All appointment times are stored in UTC. Everything a person sees or types (opening hours, slots, dates)
 * is in the SALON's timezone (Settings > Salon profile). This class is the only place that converts.
 * DST: a wall-clock time that does not exist (spring-forward gap) returns null; an ambiguous one
 * (fall-back) resolves to its first occurrence.
 */
final class SalonTime
{
    public static function tzName(?Organization $org = null): string
    {
        $org ??= Tenant::current();
        $tz = $org ? SalonSettings::for($org)->timezone : 'UTC';

        return in_array($tz, \DateTimeZone::listIdentifiers(), true) ? $tz : 'UTC';
    }

    /** A UTC instant as a Carbon in the salon's timezone (for display and wall-clock maths). */
    public static function local(mixed $utc, ?Organization $org = null): Carbon
    {
        return Carbon::parse($utc)->setTimezone(self::tzName($org));
    }

    /** Wall-clock date + time ("Y-m-d", "H:i") in the salon's timezone -> UTC Carbon, or null when that time does not exist. */
    public static function toUtc(string $date, string $time, ?Organization $org = null): ?Carbon
    {
        return self::toUtcIn($date, $time, self::tzName($org));
    }

    public static function toUtcIn(string $date, string $time, string $tz): ?Carbon
    {
        $time = substr($time, 0, 5);
        try {
            $c = Carbon::createFromFormat('Y-m-d H:i', $date.' '.$time, $tz);
        } catch (\Throwable) {
            return null;
        }
        if (! $c || $c->format('Y-m-d H:i') !== $date.' '.$time) {
            return null; // nonexistent wall-clock time (DST gap)
        }

        return $c->utc();
    }

    /** [startUtc, endUtc) of a local calendar day (23, 24 or 25 hours long across DST). */
    public static function dayRange(string $date, ?Organization $org = null): array
    {
        $tz = self::tzName($org);
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $date.' 00:00:00', $tz);
        $end = $start->copy()->addDay()->startOfDay();

        return [$start->copy()->utc(), $end->utc()];
    }

    public static function today(?Organization $org = null): Carbon
    {
        return Carbon::now(self::tzName($org))->startOfDay();
    }

    public static function nowLocal(?Organization $org = null): Carbon
    {
        return Carbon::now(self::tzName($org));
    }

    public static function dayKey(int $dow): string
    {
        return ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'][$dow - 1];
    }
}

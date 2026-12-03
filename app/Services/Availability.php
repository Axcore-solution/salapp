<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\SalonSettings;
use App\Models\Staff;
use App\Support\SalonTime;
use Axcore\CoreSaas\Models\Organization;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Computes bookable times from staff hours, days off, existing appointments, service durations and the salon rules
 * (slot step, lead time, max days ahead, buffer). Wall-clock maths happens in the salon timezone, comparisons in UTC.
 */
class Availability
{
    public SalonSettings $settings;

    public function __construct(public Organization $org)
    {
        $this->settings = SalonSettings::for($org);
    }

    /** Active staff who perform ALL the given services (optionally just one chosen person). */
    public function eligibleStaff(Collection $services, string|int|null $choice = 'any'): Collection
    {
        $need = $services->pluck('id')->all();
        $q = Staff::withoutGlobalScopes()->with(['services', 'timeOff'])->where('organization_id', $this->org->id)->where('active', true)->orderBy('sort')->orderBy('id');
        if ($choice && $choice !== 'any') {
            $q->whereKey((int) $choice);
        }

        return $q->get()->filter(fn (Staff $s) => ! array_diff($need, $s->services->pluck('id')->all()))->values();
    }

    public static function blockingQuery(int $orgId)
    {
        return Appointment::withoutGlobalScopes()->where('organization_id', $orgId)->whereIn('status', Appointment::BLOCKING)
            ->where(fn ($q) => $q->where('status', '!=', 'pending_payment')->orWhere('hold_expires_at', '>', now()));
    }

    /** Does the staff member have another appointment overlapping [start, end) (with the salon buffer around it)? */
    public function conflicts(int $staffId, Carbon $start, Carbon $end, ?int $ignoreId = null, bool $withBuffer = true): bool
    {
        $buf = $withBuffer ? $this->settings->buffer_minutes : 0;

        return self::blockingQuery($this->org->id)->where('staff_id', $staffId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('starts_at', '<', $end->copy()->addMinutes($buf))->where('ends_at', '>', $start->copy()->subMinutes($buf))->exists();
    }

    /** Is [start, end) inside one of the staff member's working windows and not on leave? */
    public function withinHours(Staff $staff, Carbon $startUtc, Carbon $endUtc): bool
    {
        $tz = SalonTime::tzName($this->org);
        $ls = $startUtc->copy()->setTimezone($tz);
        $date = $ls->toDateString();
        if ($staff->onLeave($date)) {
            return false;
        }
        foreach ($staff->windowsFor($date) as [$from, $to]) {
            $ws = SalonTime::toUtcIn($date, $from, $tz);
            $we = SalonTime::toUtcIn($date, $to, $tz);
            if ($ws && $we && $startUtc->gte($ws) && $endUtc->lte($we)) {
                return true;
            }
        }

        return false;
    }

    /** Booking rules for online clients: lead time and how far ahead. */
    public function withinRules(Carbon $startUtc): bool
    {
        $tz = SalonTime::tzName($this->org);
        $latest = Carbon::now($tz)->startOfDay()->addDays($this->settings->max_days + 1)->utc();

        return $startUtc->gte(now()->addHours($this->settings->lead_hours)) && $startUtc->lt($latest);
    }

    /**
     * Bookable start times for a local date.
     *
     * @return array<int, array{time:string, staff:array<int,int>}>  time = local "HH:MM"
     */
    public function slots(Collection $services, string|int $choice, string $date, bool $enforceRules = true, ?int $ignoreId = null): array
    {
        $duration = (int) $services->sum('duration_minutes');
        if ($duration <= 0) {
            return [];
        }
        $staffList = $this->eligibleStaff($services, $choice);
        if ($staffList->isEmpty()) {
            return [];
        }

        $tz = SalonTime::tzName($this->org);
        [$dayStart, $dayEnd] = SalonTime::dayRange($date, $this->org);
        $buf = $this->settings->buffer_minutes;
        $step = max(5, $this->settings->slot_step);

        $busy = self::blockingQuery($this->org->id)->whereIn('staff_id', $staffList->pluck('id'))
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('starts_at', '<', $dayEnd->copy()->addMinutes($buf + 24 * 60))->where('ends_at', '>', $dayStart->copy()->subMinutes($buf + 24 * 60))
            ->get(['staff_id', 'starts_at', 'ends_at'])->groupBy('staff_id');

        $out = [];
        foreach ($staffList as $staff) {
            if ($staff->onLeave($date)) {
                continue;
            }
            $mine = $busy->get($staff->id, collect());
            foreach ($staff->windowsFor($date) as [$from, $to]) {
                $windowEnd = SalonTime::toUtcIn($date, $to, $tz);
                [$h, $m] = array_map('intval', explode(':', $from));
                $cursor = $h * 60 + $m;
                [$th, $tm] = array_map('intval', explode(':', $to));
                $limit = $th * 60 + $tm;
                while ($cursor < $limit) {
                    $time = sprintf('%02d:%02d', intdiv($cursor, 60), $cursor % 60);
                    $cursor += $step;
                    $start = SalonTime::toUtcIn($date, $time, $tz);
                    if (! $start || ! $windowEnd) {
                        continue;
                    }
                    $end = $start->copy()->addMinutes($duration);
                    if ($end->gt($windowEnd)) {
                        continue;
                    }
                    if ($enforceRules && ! $this->withinRules($start)) {
                        continue;
                    }
                    $lo = $start->copy()->subMinutes($buf);
                    $hi = $end->copy()->addMinutes($buf);
                    if ($mine->contains(fn ($a) => $a->starts_at->lt($hi) && $a->ends_at->gt($lo))) {
                        continue;
                    }
                    $out[$time][] = $staff->id;
                }
            }
        }
        ksort($out);

        return collect($out)->map(fn ($ids, $time) => ['time' => $time, 'staff' => array_values(array_unique($ids))])->values()->all();
    }
}

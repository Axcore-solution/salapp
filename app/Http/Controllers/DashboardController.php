<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\Staff;
use App\Support\Access;
use App\Support\Fmt;
use App\Support\SalonTime;
use Axcore\CoreSaas\Models\Transaction;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const LIVE = ['confirmed', 'checked_in', 'completed'];

    public function show(): View
    {
        $org = Tenant::current();
        $user = auth()->user();
        $isOwner = $user->hasRole('owner');
        $staffOnly = Access::isStaffOnly($user);
        $mine = fn () => Access::scope(Appointment::query(), $user);

        $today = SalonTime::today($org);
        [$dayStart, $dayEnd] = SalonTime::dayRange($today->toDateString(), $org);
        $weekStart = $today->copy()->startOfWeek();
        [$wkStart] = SalonTime::dayRange($weekStart->toDateString(), $org);
        [, $wkEnd] = SalonTime::dayRange($weekStart->copy()->addDays(6)->toDateString(), $org);
        $monthStart = $today->copy()->startOfMonth();
        [$moStart] = SalonTime::dayRange($monthStart->toDateString(), $org);

        $todayList = $mine()->with(['staff', 'lines', 'payments'])->where('starts_at', '>=', $dayStart)->where('starts_at', '<', $dayEnd)
            ->whereNotIn('status', ['expired'])->orderBy('starts_at')->get();
        $next = $todayList->first(fn ($a) => in_array($a->status, ['confirmed', 'checked_in'], true) && $a->ends_at->gt(now()));

        $bookingsToday = $mine()->whereIn('status', self::LIVE)->where('starts_at', '>=', $dayStart)->where('starts_at', '<', $dayEnd)->count();
        $bookingsWeek = $mine()->whereIn('status', self::LIVE)->where('starts_at', '>=', $wkStart)->where('starts_at', '<', $wkEnd)->count();
        [$lwStart] = SalonTime::dayRange($weekStart->copy()->subWeek()->toDateString(), $org);
        $bookingsLastWeek = $mine()->whereIn('status', self::LIVE)->where('starts_at', '>=', $lwStart)->where('starts_at', '<', $wkStart)->count();
        $stillToCome = $todayList->filter(fn ($a) => in_array($a->status, ['confirmed', 'checked_in', 'pending_payment'], true) && $a->starts_at->gt(now()))->count();

        $revThis = $revLast = $held = $outstanding = 0.0;
        $newClients = $returning = 0;
        $topServices = collect();
        if (! $staffOnly) {
            $ledger = fn ($from, $to) => (Transaction::where('organization_id', $org->id)->where('direction', 'credit')->whereBetween('occurred_on', [$from, $to])->sum('amount_cents')
                - Transaction::where('organization_id', $org->id)->where('direction', 'debit')->whereBetween('occurred_on', [$from, $to])->sum('amount_cents')) / 100;
            $revThis = $isOwner ? $ledger($monthStart->toDateString(), $monthStart->copy()->endOfMonth()->toDateString()) : 0;
            $revLast = $isOwner ? $ledger($monthStart->copy()->subMonthNoOverflow()->toDateString(), $monthStart->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()) : 0;

            // Money received for appointments that have not happened yet (not revenue until the visit is completed).
            $held = (float) DB::table('payments')->join('appointments', 'appointments.id', '=', 'payments.appointment_id')
                ->where('payments.organization_id', $org->id)->whereIn('appointments.status', ['pending_payment', 'confirmed', 'checked_in'])
                ->selectRaw("COALESCE(SUM(CASE WHEN payments.kind = 'refund' THEN -payments.amount_cents ELSE payments.amount_cents END), 0) as held")->value('held') / 100;

            $outstanding = Appointment::with('payments')->whereIn('status', ['checked_in', 'completed'])->where('starts_at', '>=', now()->subDays(120))->get()->sum(fn ($a) => $a->balanceCents()) / 100;

            $monthClients = Appointment::whereIn('status', self::LIVE)->where('starts_at', '>=', $moStart)->whereNotNull('client_id')->distinct()->pluck('client_id');
            $returningIds = Appointment::whereIn('status', ['completed', 'checked_in', 'confirmed'])->whereIn('client_id', $monthClients)->where('starts_at', '<', $moStart)->distinct()->pluck('client_id');
            $returning = $returningIds->count();
            $newClients = $monthClients->count() - $returning;

            $topServices = DB::table('appointment_services')->join('appointments', 'appointments.id', '=', 'appointment_services.appointment_id')
                ->where('appointments.organization_id', $org->id)->whereIn('appointments.status', self::LIVE)->where('appointments.starts_at', '>=', now()->subDays(30))
                ->selectRaw('appointment_services.name as name, COUNT(*) as c')->groupBy('appointment_services.name')->orderByDesc('c')->limit(6)->get();
        }

        // Bookings per day: 6 days back, today, and 7 days ahead (salon-local days).
        $days = collect(range(-6, 7))->map(fn ($i) => $today->copy()->addDays($i));
        [$chartStart] = SalonTime::dayRange($days->first()->toDateString(), $org);
        [, $chartEnd] = SalonTime::dayRange($days->last()->toDateString(), $org);
        $perDay = $mine()->whereIn('status', self::LIVE)->where('starts_at', '>=', $chartStart)->where('starts_at', '<', $chartEnd)->get(['starts_at'])
            ->groupBy(fn ($a) => SalonTime::local($a->starts_at, $org)->toDateString())->map->count();

        $hour = (int) SalonTime::nowLocal($org)->format('G');
        $pct = fn (float $now, float $prev) => $prev > 0 ? (($now - $prev) / $prev) * 100 : ($now > 0 ? 100.0 : 0.0);

        return view('dashboard', [
            'greeting' => $hour < 12 ? __('Good morning') : ($hour < 18 ? __('Good afternoon') : __('Good evening')),
            'firstName' => explode(' ', trim($user->name))[0], 'isOwner' => $isOwner, 'staffOnly' => $staffOnly,
            'todayList' => $todayList, 'next' => $next, 'today' => $today,
            'bookingsToday' => $bookingsToday, 'bookingsWeek' => $bookingsWeek, 'weekDelta' => $pct((float) $bookingsWeek, (float) $bookingsLastWeek), 'stillToCome' => $stillToCome,
            'revThis' => $revThis, 'revDelta' => $pct($revThis, $revLast), 'held' => $held, 'outstanding' => $outstanding,
            'newClients' => $newClients, 'returning' => $returning,
            'topServices' => $topServices,
            'perDay' => ['labels' => $days->map(fn ($d) => $d->format('j'))->all(), 'tips' => $days->map(fn ($d) => Fmt::dayMonth($d))->all(), 'values' => $days->map(fn ($d) => (int) ($perDay[$d->toDateString()] ?? 0))->all()],
            'hasLogo' => (bool) $org->logoUrl(), 'hasServices' => Service::exists(), 'hasStaff' => Staff::exists(),
            'slug' => $org->slug,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\SalonSettings;
use App\Models\Service;
use App\Models\Staff;
use App\Support\Access;
use App\Support\Fmt;
use App\Support\SalonTime;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CalendarController extends Controller
{
    private function staffFor(Request $request)
    {
        $q = Staff::where('active', true)->with('timeOff')->orderBy('sort')->orderBy('id');
        if (Access::isStaffOnly($request->user())) {
            $q->where('id', Access::staffIdFor($request->user()) ?: 0);
        }

        return $q->get();
    }

    public function index(Request $request): View
    {
        $org = Tenant::current();
        $settings = SalonSettings::for($org);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? $request->query('date') : SalonTime::today($org)->toDateString();
        $view = in_array($request->query('view'), ['day', 'week', 'month', 'staff'], true) ? $request->query('view') : 'staff';

        $cfg = [
            'eventsUrl' => route('calendar.events'), 'createUrl' => route('appointments.create'), 'rescheduleUrl' => url('/appointments/__ID__/reschedule'),
            'date' => $date, 'view' => $view, 'today' => SalonTime::today($org)->toDateString(), 'step' => max(5, $settings->slot_step), 'locale' => \Axcore\CoreSaas\Support\Locales::htmlLang(),
            'canCreate' => true, 'canDrag' => true, 'staffOnly' => Access::isStaffOnly($request->user()),
            'weekStart' => 1,
            'i18n' => [
                'today' => __('Today'), 'day' => __('Day'), 'week' => __('Week'), 'month' => __('Month'), 'staffView' => __('By staff'), 'agenda' => __('Agenda'),
                'allStaff' => __('All staff'), 'allStatus' => __('All statuses'), 'loading' => __('Loading...'), 'none' => __('No appointments'), 'noneDay' => __('Nothing booked on this day.'),
                'prev' => __('Previous'), 'next' => __('Next'), 'client' => __('Client'), 'services' => __('Services'), 'staff' => __('Staff'), 'when' => __('When'), 'duration' => __('Duration'),
                'total' => __('Total'), 'paid' => __('Paid so far'), 'balance' => __('Balance due'), 'payment' => __('Payment'), 'deposit' => __('Deposit'), 'status' => __('Status'), 'notes' => __('Notes'),
                'open' => __('Open appointment'), 'newBooking' => __('New booking at :time', ['time' => ':time']), 'more' => __('+:n more', ['n' => ':n']), 'moved' => __('Moved'), 'error' => __('Could not load the calendar. Please try again.'),
                'dragHint' => __('Drag an appointment to reschedule it'), 'closed' => __('Closed'), 'onLeave' => __('Day off'), 'filters' => __('Filters'), 'colourBy' => __('Colour by'), 'byStaff' => __('Staff'), 'byStatus' => __('Status'),
                'appointments' => __('appointments'), 'phone' => __('Phone'),
            ],
        ];

        return view('calendar.index', ['cfg' => $cfg, 'staffList' => $this->staffFor($request), 'statuses' => Appointment::statusLabels(), 'canBook' => true]);
    }

    public function events(Request $request): JsonResponse
    {
        $org = Tenant::current();
        $data = $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $from = Carbon::parse($data['from']);
        $to = Carbon::parse($data['to']);
        abort_if($from->diffInDays($to) > 62, 422);

        [$start] = SalonTime::dayRange($from->toDateString(), $org);
        [, $end] = SalonTime::dayRange($to->toDateString(), $org);

        $rows = Access::scope(Appointment::with(['staff', 'lines', 'payments']), $request->user())
            ->where('status', '!=', 'expired')->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->where(fn ($q) => $q->where('status', '!=', 'pending_payment')->orWhere('hold_expires_at', '>', now()))
            ->orderBy('starts_at')->limit(1500)->get();

        $money = fn (int $c) => Fmt::money($c / 100);
        $events = $rows->map(function (Appointment $a) use ($money) {
            $s = $a->localStart();
            $e = $a->localEnd();
            $paid = max(0, $a->paidCents());
            $dep = null;
            if ($a->payment_mode === 'online' && $a->deposit_cents > 0) {
                $full = $a->isFullOnline();
                $isPaid = $paid >= $a->deposit_cents;
                $dep = ['amount' => $money($a->deposit_cents), 'percent' => $a->depositPercent(), 'paid' => $isPaid, 'full' => $full, 'title' => $full ? __('Full payment') : __('Deposit'),
                    'label' => $full ? ($isPaid ? __('Paid in full') : __('Payment pending')) : ($isPaid ? __('Deposit paid') : __('Deposit pending'))];
            }

            return [
                'id' => $a->id, 'staff_id' => $a->staff_id, 'staff' => $a->staff?->name, 'status' => $a->status, 'statusLabel' => $a->statusLabel(), 'tone' => $a->statusTone(),
                'start' => $s->format('Y-m-d\TH:i'), 'end' => $e->format('Y-m-d\TH:i'), 'date' => $s->toDateString(),
                'dateLabel' => Fmt::shortLongDate($s), 'timeLabel' => Fmt::time($s).' – '.Fmt::time($e), 'startLabel' => Fmt::time($s),
                'duration' => Service::durationLabel($a->durationMinutes()), 'client' => $a->name, 'phone' => $a->phone, 'services' => $a->lines->pluck('name')->all(),
                'total' => $money($a->total_cents), 'paid' => $money($paid), 'balance' => $money($a->balanceCents()),
                'mode' => $a->payment_mode === 'online' ? __('Online') : __('Cash'), 'deposit' => $dep, 'notes' => $a->notes,
                'url' => route('appointments.show', $a), 'active' => $a->isActive(), 'draggable' => $a->isActive() && $a->status !== 'completed',
            ];
        })->values();

        $staff = $this->staffFor($request)->map(fn (Staff $s) => [
            'id' => $s->id, 'name' => $s->name, 'color' => $s->color, 'title' => $s->title, 'hours' => collect(Staff::DAYS)->map(fn ($l, $k) => array_values($s->working_hours[$k] ?? []))->all(),
            'off' => $s->timeOff->filter(fn ($t) => $t->ends_on->toDateString() >= $from->toDateString() && $t->starts_on->toDateString() <= $to->toDateString())->map(fn ($t) => [$t->starts_on->toDateString(), $t->ends_on->toDateString()])->values(),
        ])->values();

        return response()->json(['events' => $events, 'staff' => $staff, 'tz' => SalonTime::tzName($org)]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Support\Fmt;
use App\Support\Period;
use App\Support\SalonTime;
use Axcore\CoreSaas\Models\Expense;
use Axcore\CoreSaas\Models\Transaction;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public const CATEGORIES = ['salaries', 'rent', 'utilities', 'products', 'equipment', 'maintenance', 'marketing', 'other'];

    public static function categories(): array
    {
        return [
            'salaries' => __('Salaries'), 'rent' => __('Rent'), 'utilities' => __('Utilities'), 'products' => __('Products and supplies'),
            'equipment' => __('Equipment'), 'maintenance' => __('Maintenance'), 'marketing' => __('Marketing'), 'other' => __('Other'),
        ];
    }

    public static function categoryLabel(?string $k): string
    {
        return self::categories()[(string) $k] ?? ucfirst((string) $k);
    }

    /** Ledger descriptions are stored in English ("Appointment: Name" / "Refund: Name"); show them translated. */
    public static function describe(?string $description, string $direction): string
    {
        $name = preg_replace('/^(Appointment|Refund):\s*/u', '', (string) $description);

        return $direction === 'debit' ? __('Refund: :name', ['name' => $name]) : __('Payment: :name', ['name' => $name]);
    }

    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);
        $orgId = Tenant::id();

        $tx = $period->apply(Transaction::where('organization_id', $orgId), 'occurred_on')->orderByDesc('occurred_on')->orderByDesc('id')->get();
        $expenses = $period->apply(Expense::where('organization_id', $orgId), 'spent_on')->get();

        $entries = $tx->map(fn (Transaction $t) => (object) [
            'type' => $t->direction === 'credit' ? 'in' : 'refund', 'date' => $t->occurred_on, 'title' => self::describe($t->description, $t->direction),
            'sub' => $t->direction === 'credit' ? __('Payment received') : __('Refund'), 'amount' => $t->amount(), 'appointment' => $t->reference_type === Appointment::class ? $t->reference_id : null, 'expense' => null,
            'sort' => $t->occurred_on->format('Ymd').str_pad((string) $t->id, 9, '0', STR_PAD_LEFT),
        ])->concat($expenses->map(fn (Expense $e) => (object) [
            'type' => 'out', 'date' => $e->spent_on, 'title' => $e->description ?: self::categoryLabel($e->category), 'sub' => self::categoryLabel($e->category), 'amount' => $e->amount(),
            'appointment' => null, 'expense' => $e->id, 'sort' => $e->spent_on->format('Ymd').str_pad((string) $e->id, 9, '0', STR_PAD_LEFT),
        ]))->sortByDesc('sort')->values();

        $in = $tx->where('direction', 'credit')->sum(fn ($t) => $t->amount());
        $refunds = $tx->where('direction', 'debit')->sum(fn ($t) => $t->amount());

        return view('accounting.index', [
            'period' => $period, 'entries' => $entries->take(80), 'entryCount' => $entries->count(),
            'moneyIn' => $in - $refunds, 'refunds' => $refunds, 'moneyOut' => $expenses->sum(fn ($e) => $e->amount()),
            'categories' => self::categories(), 'deposits' => self::depositData($period),
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', self::CATEGORIES)], 'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:10000000'], 'spent_on' => ['required', 'date'],
        ]);

        Expense::create([
            'organization_id' => Tenant::id(), 'category' => $data['category'], 'description' => $data['description'] ?? null,
            'amount_cents' => (int) round($data['amount'] * 100), 'currency' => Tenant::current()?->currency ?: 'USD', 'spent_on' => $data['spent_on'],
        ]);

        return back()->with('status', __('Expense recorded'));
    }

    public function destroyExpense(int $expense): RedirectResponse
    {
        Expense::where('organization_id', Tenant::id())->findOrFail($expense)->delete();

        return back()->with('status', __('Expense deleted'));
    }

    public function report(Request $request): View
    {
        return view('accounting.report', self::summaryData(Period::fromRequest($request, 'this_year')));
    }

    /** UTC bounds of a period expressed in salon-local days. */
    private static function bounds(Period $period): array
    {
        return $period->from ? [SalonTime::dayRange($period->from->toDateString())[0], SalonTime::dayRange($period->to->toDateString())[1]] : [null, null];
    }

    /** Deposits held (paid for future/active appointments) vs earned (paid for completed visits) vs kept (no-show / late fees). */
    public static function depositData(Period $period): array
    {
        $orgId = Tenant::id();
        [$from, $to] = self::bounds($period);
        $rows = DB::table('payments')->join('appointments', 'appointments.id', '=', 'payments.appointment_id')->where('payments.organization_id', $orgId)
            ->when($from, fn ($q) => $q->where('appointments.starts_at', '>=', $from)->where('appointments.starts_at', '<', $to))
            ->selectRaw("appointments.status as status, SUM(CASE WHEN payments.kind = 'refund' THEN -payments.amount_cents ELSE payments.amount_cents END) as net")->groupBy('appointments.status')->pluck('net', 'status');

        $held = (int) (($rows['pending_payment'] ?? 0) + ($rows['confirmed'] ?? 0) + ($rows['checked_in'] ?? 0));

        return ['held' => $held / 100, 'earned' => (int) ($rows['completed'] ?? 0) / 100, 'kept' => (int) (($rows['no_show'] ?? 0) + ($rows['cancelled'] ?? 0) + ($rows['expired'] ?? 0)) / 100];
    }

    /** Profit and loss numbers, shared by the report page and its exports. */
    public static function summaryData(Period $period): array
    {
        $orgId = Tenant::id();
        $tx = $period->apply(Transaction::where('organization_id', $orgId), 'occurred_on')->get();
        $out = $period->apply(Expense::where('organization_id', $orgId), 'spent_on')->get();
        $credit = $tx->where('direction', 'credit');
        $debit = $tx->where('direction', 'debit');

        $incomeRows = [
            ['label' => __('Payments received'), 'count' => $credit->count(), 'amount' => $credit->sum(fn ($t) => $t->amount())],
            ['label' => __('Refunds'), 'count' => $debit->count(), 'amount' => -$debit->sum(fn ($t) => $t->amount())],
        ];
        $expensesByCategory = $out->groupBy('category')->map(fn ($g, $cat) => ['label' => self::categoryLabel($cat), 'count' => $g->count(), 'amount' => $g->sum(fn ($e) => $e->amount())])->sortByDesc('amount')->values()->all();

        $net = fn ($rows) => $rows->where('direction', 'credit')->sum(fn ($t) => $t->amount()) - $rows->where('direction', 'debit')->sum(fn ($t) => $t->amount());
        $from = $period->from ?? Carbon::parse(min($tx->min('occurred_on')?->toDateString() ?? now()->toDateString(), $out->min('spent_on')?->toDateString() ?? now()->toDateString()))->max(now()->subMonthsNoOverflow(11));
        $to = $period->to ?? now();
        $cursor = $from->copy()->startOfMonth();
        $monthly = [];
        while ($cursor->lte($to) && count($monthly) < 24) {
            $key = $cursor->format('Y-m');
            $monthly[] = [
                'key' => $key, 'label' => Fmt::monthYear($cursor), 'short' => Fmt::month($cursor),
                'income' => $net($tx->filter(fn ($t) => $t->occurred_on->format('Y-m') === $key)),
                'expenses' => $out->filter(fn ($e) => $e->spent_on->format('Y-m') === $key)->sum(fn ($e) => $e->amount()),
            ];
            $cursor->addMonthNoOverflow();
        }

        // Earned service value by staff and by service: completed appointments in the period.
        [$ub, $ue] = self::bounds($period);
        $done = Appointment::with(['staff', 'lines'])->where('status', 'completed')->when($ub, fn ($q) => $q->where('starts_at', '>=', $ub)->where('starts_at', '<', $ue))->get();
        $byStaff = $done->groupBy('staff_id')->map(fn ($g) => ['label' => $g->first()->staff?->name ?? '-', 'count' => $g->count(), 'amount' => $g->sum('total_cents') / 100])->sortByDesc('amount')->values()->all();
        $byService = $done->flatMap->lines->groupBy('name')->map(fn ($g, $name) => ['label' => $name, 'count' => $g->count(), 'amount' => $g->sum('price_cents') / 100])->sortByDesc('amount')->values()->all();

        return [
            'period' => $period, 'income' => $net($tx), 'expenses' => $out->sum(fn ($e) => $e->amount()), 'incomeByType' => $incomeRows,
            'expensesByCategory' => $expensesByCategory, 'monthly' => $monthly, 'byStaff' => $byStaff, 'byService' => $byService, 'deposits' => self::depositData($period),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Staff;
use App\Support\Access;
use App\Support\Fmt;
use App\Support\Money;
use App\Support\Period;
use Axcore\CoreSaas\Export\Report;
use Axcore\CoreSaas\Models\Expense;
use Axcore\CoreSaas\Models\Transaction;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Every list can be exported as CSV (Excel-safe), branded PDF or a print page from one definition. */
class ExportController extends Controller
{
    public const DATASETS = ['clients', 'appointments', 'payments', 'services', 'staff', 'ledger', 'expenses', 'summary'];
    private const OWNER_ONLY = ['services', 'staff', 'ledger', 'expenses', 'summary'];

    public function __invoke(Request $request, string $dataset): Response
    {
        $user = $request->user();
        abort_if(Access::isStaffOnly($user), 403);
        abort_if(in_array($dataset, self::OWNER_ONLY, true) && ! $user->hasRole('owner'), 403);
        $format = in_array($request->query('format'), ['csv', 'pdf', 'print'], true) ? (string) $request->query('format') : 'pdf';
        [$title, $sections, $meta, $orientation, $basename] = $this->{$dataset}($request);

        return (new Report(Tenant::current(), $title, $sections, $meta, $orientation))->respond($format, $basename);
    }

    private static function fm(float $v): string
    {
        return Money::format($v, null, null, true);
    }

    private static function money(float $v): array
    {
        return ['display' => self::fm($v), 'raw' => Fmt::raw($v)];
    }

    private static function date($d): array
    {
        return ['display' => $d ? Fmt::date($d) : null, 'raw' => $d?->toDateString()];
    }

    private function clients(Request $request): array
    {
        $rows = ClientController::search(trim((string) $request->query('q')))->withCount(['appointments as visits_count' => fn ($x) => $x->where('status', 'completed')])->orderBy('client_no')->get();

        return [__('Clients'), [[
            'columns' => ['code' => ['label' => __('ID')], 'name' => ['label' => __('Name')], 'phone' => ['label' => __('Phone')], 'email' => ['label' => __('Email')], 'allergies' => ['label' => __('Allergies')], 'since' => ['label' => __('Client since')], 'visits' => ['label' => __('Visits'), 'align' => 'right']],
            'rows' => $rows->map(fn (Client $c) => ['code' => $c->code(), 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email, 'allergies' => $c->allergies, 'since' => self::date($c->created_at), 'visits' => (string) $c->visits_count])->all(),
            'empty' => __('No clients yet.'),
        ]], ['summary' => [['label' => __('Clients'), 'value' => (string) $rows->count()]]], 'landscape', 'clients'];
    }

    private function appointments(Request $request): array
    {
        $period = Period::fromRequest($request, 'this_month');
        $rows = $period->applyUtc(Appointment::with(['staff', 'lines', 'payments']), 'starts_at')->orderBy('starts_at')->get();

        return [__('Appointments'), [[
            'columns' => ['when' => ['label' => __('Date and time')], 'client' => ['label' => __('Client')], 'phone' => ['label' => __('Phone')], 'services' => ['label' => __('Services')], 'staff' => ['label' => __('Staff')], 'mode' => ['label' => __('Payment')], 'status' => ['label' => __('Status')], 'total' => ['label' => __('Total'), 'align' => 'right'], 'paid' => ['label' => __('Paid'), 'align' => 'right']],
            'rows' => $rows->map(fn (Appointment $a) => [
                'when' => ['display' => Fmt::dateTime($a->localStart()), 'raw' => $a->localStart()->format('Y-m-d H:i')], 'client' => $a->name, 'phone' => $a->phone, 'services' => $a->lines->pluck('name')->implode(', '),
                'staff' => $a->staff?->name, 'mode' => $a->payment_mode === 'online' ? ($a->isFullOnline() ? __('Online (paid in full)') : __('Online (deposit)')) : __('Cash'), 'status' => $a->statusLabel(), 'total' => self::money($a->total_cents / 100), 'paid' => self::money(max(0, $a->paidCents()) / 100),
            ])->all(),
            'empty' => __('No appointments in this period.'),
        ]], ['subtitle' => $period->label(), 'summary' => [['label' => __('Appointments'), 'value' => (string) $rows->count()], ['label' => __('Completed'), 'value' => (string) $rows->where('status', 'completed')->count()], ['label' => __('Cancelled or no-show'), 'value' => (string) $rows->whereIn('status', ['cancelled', 'no_show'])->count()]]], 'landscape', 'appointments-'.$period->key];
    }

    private function payments(Request $request): array
    {
        $period = Period::fromRequest($request, 'this_month');
        $rows = $period->applyUtc(Payment::with('appointment'), 'paid_at')->orderBy('paid_at')->get();
        $in = $rows->where('kind', '!=', 'refund')->sum(fn ($p) => $p->amount());
        $out = $rows->where('kind', 'refund')->sum(fn ($p) => $p->amount());

        return [__('Payments'), [[
            'columns' => ['date' => ['label' => __('Date')], 'client' => ['label' => __('Client')], 'kind' => ['label' => __('Type')], 'method' => ['label' => __('Method')], 'ref' => ['label' => __('Reference')], 'amount' => ['label' => __('Amount'), 'align' => 'right']],
            'rows' => $rows->map(fn (Payment $p) => ['date' => self::date($p->paid_at), 'client' => $p->appointment?->name, 'kind' => Payment::kindLabels()[$p->kind] ?? $p->kind, 'method' => Payment::methodLabel($p->method), 'ref' => $p->reference ?: $p->note, 'amount' => self::money($p->isRefund() ? -$p->amount() : $p->amount())])->all(),
            'empty' => __('No payments in this period.'),
        ]], ['subtitle' => $period->label(), 'summary' => [['label' => __('Received'), 'value' => self::fm($in)], ['label' => __('Refunded'), 'value' => self::fm($out)], ['label' => __('Net'), 'value' => self::fm($in - $out)]]], 'landscape', 'payments-'.$period->key];
    }

    private function services(Request $request): array
    {
        $rows = Service::with(['category', 'staff'])->orderBy('category_id')->orderBy('sort')->get();

        return [__('Services'), [[
            'columns' => ['cat' => ['label' => __('Category')], 'name' => ['label' => __('Service')], 'dur' => ['label' => __('Duration')], 'staff' => ['label' => __('Staff')], 'active' => ['label' => __('Active')], 'price' => ['label' => __('Price'), 'align' => 'right']],
            'rows' => $rows->map(fn (Service $s) => ['cat' => $s->category?->name, 'name' => $s->name, 'dur' => Service::durationLabel($s->duration_minutes), 'staff' => $s->staff->pluck('name')->implode(', '), 'active' => $s->active ? __('Yes') : __('No'), 'price' => self::money($s->price())])->all(),
            'empty' => __('No services yet.'),
        ]], ['summary' => [['label' => __('Services'), 'value' => (string) $rows->count()]]], 'landscape', 'services'];
    }

    private function staff(Request $request): array
    {
        $rows = Staff::with(['services', 'user'])->orderBy('sort')->get();

        return [__('Staff'), [[
            'columns' => ['name' => ['label' => __('Name')], 'title' => ['label' => __('Title')], 'services' => ['label' => __('Services')], 'login' => ['label' => __('Login')], 'active' => ['label' => __('Active')]],
            'rows' => $rows->map(fn (Staff $s) => ['name' => $s->name, 'title' => $s->title, 'services' => (string) $s->services->count(), 'login' => $s->user?->email, 'active' => $s->active ? __('Yes') : __('No')])->all(),
            'empty' => __('No staff yet.'),
        ]], ['summary' => [['label' => __('Staff'), 'value' => (string) $rows->count()]]], 'portrait', 'staff'];
    }

    private function ledger(Request $request): array
    {
        $period = Period::fromRequest($request);
        $orgId = Tenant::id();
        $in = $period->apply(Transaction::where('organization_id', $orgId), 'occurred_on')->get()
            ->map(fn ($t) => ['date' => $t->occurred_on, 'id' => 'TX-'.str_pad((string) $t->id, 6, '0', STR_PAD_LEFT), 'desc' => AccountingController::describe($t->description, $t->direction), 'cat' => $t->direction === 'credit' ? __('Payment received') : __('Refund'), 'in' => $t->direction === 'credit' ? $t->amount() : 0.0, 'out' => $t->direction === 'debit' ? $t->amount() : 0.0]);
        $out = $period->apply(Expense::where('organization_id', $orgId), 'spent_on')->get()
            ->map(fn ($e) => ['date' => $e->spent_on, 'id' => 'EXP-'.str_pad((string) $e->id, 6, '0', STR_PAD_LEFT), 'desc' => $e->description ?: AccountingController::categoryLabel($e->category), 'cat' => AccountingController::categoryLabel($e->category), 'in' => 0.0, 'out' => $e->amount()]);
        $bal = 0.0;
        $rows = $in->concat($out)->sortBy(fn ($r) => $r['date']->format('Ymd').$r['id'])->values()->map(function ($r) use (&$bal) {
            $bal += $r['in'] - $r['out'];

            return ['date' => self::date($r['date']), 'ref' => $r['id'], 'desc' => $r['desc'], 'cat' => $r['cat'], 'in' => $r['in'] ? self::money($r['in']) : '', 'out' => $r['out'] ? self::money($r['out']) : '', 'balance' => self::money($bal)];
        })->all();

        return [__('Ledger'), [[
            'columns' => ['date' => ['label' => __('Date')], 'ref' => ['label' => __('Reference')], 'desc' => ['label' => __('Description')], 'cat' => ['label' => __('Category')], 'in' => ['label' => __('Money in'), 'align' => 'right'], 'out' => ['label' => __('Money out'), 'align' => 'right'], 'balance' => ['label' => __('Balance'), 'align' => 'right']],
            'rows' => $rows,
        ]], ['subtitle' => $period->label(), 'summary' => [['label' => __('Money in'), 'value' => self::fm($in->sum('in'))], ['label' => __('Money out'), 'value' => self::fm($out->sum('out') + $in->sum('out'))], ['label' => __('Net'), 'value' => self::fm($in->sum('in') - $in->sum('out') - $out->sum('out'))]]], 'landscape', 'ledger-'.$period->key];
    }

    private function expenses(Request $request): array
    {
        $period = Period::fromRequest($request);
        $rows = $period->apply(Expense::where('organization_id', Tenant::id()), 'spent_on')->orderBy('spent_on')->get();

        return [__('Expenses'), [[
            'columns' => ['date' => ['label' => __('Date')], 'cat' => ['label' => __('Category')], 'desc' => ['label' => __('Description')], 'amount' => ['label' => __('Amount'), 'align' => 'right']],
            'rows' => $rows->map(fn ($e) => ['date' => self::date($e->spent_on), 'cat' => AccountingController::categoryLabel($e->category), 'desc' => $e->description, 'amount' => self::money($e->amount())])->all(),
            'empty' => __('No expenses in this period.'),
        ]], ['subtitle' => $period->label(), 'summary' => [['label' => __('Total expenses'), 'value' => self::fm($rows->sum(fn ($e) => $e->amount()))]]], 'portrait', 'expenses-'.$period->key];
    }

    private function summary(Request $request): array
    {
        $r = AccountingController::summaryData(Period::fromRequest($request));
        $mk = fn ($rows) => collect($rows)->map(fn ($x) => ['label' => $x['label'], 'count' => (string) $x['count'], 'amount' => self::money($x['amount'])])->all();
        $d = $r['deposits'];

        return [__('Profit and loss'), [
            ['title' => __('Income'), 'columns' => ['label' => ['label' => __('Source')], 'count' => ['label' => __('Entries'), 'align' => 'right'], 'amount' => ['label' => __('Amount'), 'align' => 'right']], 'rows' => $mk($r['incomeByType'])],
            ['title' => __('Expenses by category'), 'columns' => ['label' => ['label' => __('Category')], 'count' => ['label' => __('Entries'), 'align' => 'right'], 'amount' => ['label' => __('Amount'), 'align' => 'right']], 'rows' => $mk($r['expensesByCategory'])],
            ['title' => __('Completed visits by staff'), 'columns' => ['label' => ['label' => __('Staff')], 'count' => ['label' => __('Visits'), 'align' => 'right'], 'amount' => ['label' => __('Value'), 'align' => 'right']], 'rows' => $mk($r['byStaff'])],
            ['title' => __('Completed visits by service'), 'columns' => ['label' => ['label' => __('Service')], 'count' => ['label' => __('Times'), 'align' => 'right'], 'amount' => ['label' => __('Value'), 'align' => 'right']], 'rows' => $mk($r['byService'])],
            ['title' => __('Deposits'), 'columns' => ['label' => ['label' => __('Status')], 'amount' => ['label' => __('Amount'), 'align' => 'right']], 'rows' => [
                ['label' => __('Held for upcoming appointments'), 'amount' => self::money($d['held'])], ['label' => __('Earned (visit completed)'), 'amount' => self::money($d['earned'])], ['label' => __('Kept (no-show or late cancellation)'), 'amount' => self::money($d['kept'])],
            ]],
            ['title' => __('Month by month'), 'columns' => ['month' => ['label' => __('Month')], 'income' => ['label' => __('Income'), 'align' => 'right'], 'expenses' => ['label' => __('Expenses'), 'align' => 'right'], 'net' => ['label' => __('Net'), 'align' => 'right']],
                'rows' => collect($r['monthly'])->map(fn ($m) => ['month' => $m['label'], 'income' => self::money($m['income']), 'expenses' => self::money($m['expenses']), 'net' => self::money($m['income'] - $m['expenses'])])->all()],
        ], ['subtitle' => $r['period']->label(), 'summary' => [['label' => __('Income'), 'value' => self::fm($r['income'])], ['label' => __('Expenses'), 'value' => self::fm($r['expenses'])], ['label' => __('Net profit'), 'value' => self::fm($r['income'] - $r['expenses'])]]], 'portrait', 'profit-and-loss-'.$r['period']->key];
    }
}

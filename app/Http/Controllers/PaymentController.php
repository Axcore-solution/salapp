<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use App\Services\Cancellations;
use App\Services\Ledger;
use App\Support\Access;
use App\Support\Fmt;
use App\Support\Period;
use Axcore\CoreSaas\Pdf\InvoiceBuilder;
use Axcore\CoreSaas\Support\Pdf;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /** Payments list (owner + reception). */
    public function index(Request $request): View
    {
        $period = Period::fromRequest($request, 'this_month');
        $rows = $period->applyUtc(Payment::with('appointment.staff'), 'paid_at')->orderByDesc('paid_at')->orderByDesc('id')->paginate(30)->withQueryString();
        $all = $period->applyUtc(Payment::query(), 'paid_at')->get();

        return view('payments.index', [
            'payments' => $rows, 'period' => $period,
            'in' => $all->where('kind', '!=', 'refund')->sum('amount_cents') / 100, 'out' => $all->where('kind', 'refund')->sum('amount_cents') / 100,
        ]);
    }

    /** Records money taken at the salon (balance, or the whole price). */
    public function store(Request $request, Appointment $appointment): RedirectResponse
    {
        $a = $this->seeAppointment($appointment)->load('payments');
        abort_unless(in_array($a->status, ['confirmed', 'checked_in', 'completed', 'pending_payment'], true), 422);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'method' => ['required', 'in:'.implode(',', Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:120'], 'note' => ['nullable', 'string', 'max:255'],
        ]);
        $cents = (int) round($data['amount'] * 100);
        if ($cents > $a->balanceCents()) {
            return back()->withInput()->withErrors(['amount' => __('The amount is more than the balance due (:amount).', ['amount' => Fmt::money($a->balanceCents() / 100)])]);
        }

        Ledger::record($a, $data['method'], Ledger::kindFor($a, $cents), $cents, $request->user(), null, null, trim(($data['reference'] ?? '').' '.($data['note'] ?? '')) ?: null);

        return redirect()->route('appointments.show', $a)->with('status', __('Payment recorded'))->with('status_detail', Fmt::money($cents / 100));
    }

    /** Staff hands the client a cash refund that was due in person. */
    public function settleRefund(Request $request, Appointment $appointment, Cancellations $cancellations): RedirectResponse
    {
        $a = $this->seeAppointment($appointment);
        abort_unless($a->refund_due_cents > 0, 422);
        $cancellations->settleCashRefund($a, $request->user());

        return back()->with('status', __('Refund recorded'));
    }

    public function receipt(Request $request, Payment $payment, InvoiceBuilder $builder): Response
    {
        $payment->load('appointment.lines');
        $a = $this->seeAppointment($payment->appointment);
        abort_if($payment->isRefund(), 404);
        $number = 'REC-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);

        $pdf = $builder->build(Tenant::current(), [
            'invoice_number' => $number, 'issued_on' => $payment->paid_at?->toDateString() ?? now()->toDateString(),
            'billed_to' => $a->name, 'billed_to_lines' => [$a->phone, $a->email],
            'lines' => [['description' => Payment::kindLabels()[$payment->kind].' - '.$a->lines->pluck('name')->implode(', ').' ('.Fmt::date($a->localStart()).')', 'amount' => $payment->amount()]],
            'status' => __('Paid'),
            'notes' => __('Paid by :method', ['method' => Payment::methodLabel($payment->method)]).($payment->reference ? ' · '.$payment->reference : ''),
        ]);

        return Pdf::respond($pdf, strtolower($number).'.pdf', download: $request->boolean('download'), pageNumbers: false);
    }

    /** Invoice for the whole appointment: service lines, minus what was already paid (the balance is the total). */
    public function invoice(Request $request, Appointment $appointment, InvoiceBuilder $builder): Response
    {
        $a = $this->seeAppointment($appointment)->load('lines', 'payments');
        $number = 'INV-'.str_pad((string) $a->id, 6, '0', STR_PAD_LEFT);
        $paid = max(0, $a->paidCents());
        $due = max(0, $a->total_cents - $paid);

        $lines = $a->lines->map(fn ($l) => ['description' => $l->name.' ('.\App\Models\Service::durationLabel($l->duration_minutes).')', 'amount' => $l->price_cents / 100])->all();
        if ($due > 0 && $paid > 0) {
            $lines[] = ['description' => __('Already paid (deposit and payments)'), 'amount' => -$paid / 100];
        }

        $pdf = $builder->build(Tenant::current(), [
            'invoice_number' => $number, 'issued_on' => $a->localStart()->toDateString(),
            'billed_to' => $a->name, 'billed_to_lines' => [$a->phone, $a->email, __('Appointment: :date', ['date' => Fmt::dateTime($a->localStart())])],
            'lines' => $lines, 'status' => $due > 0 ? 'Due' : 'Paid',
            'notes' => __('Total :total · paid :paid · balance :due', ['total' => Fmt::money($a->total_cents / 100, null, null, true), 'paid' => Fmt::money($paid / 100, null, null, true), 'due' => Fmt::money($due / 100, null, null, true)]),
        ]);

        return Pdf::respond($pdf, strtolower($number).'.pdf', download: $request->boolean('download'), pageNumbers: false);
    }
}

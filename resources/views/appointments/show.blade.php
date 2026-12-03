@extends('layouts.app')
@section('title', __('Appointment'))
@section('content')
@php
  $m = fn (int $c) => \App\Support\Money::format($c / 100);
  $paid = max(0, $a->paidCents());
  $balance = $a->balanceCents();
  $s = $a->localStart(); $e = $a->localEnd();
  $dec = \Axcore\CoreSaas\Support\Currencies::ALL[\App\Support\Fmt::currency()][3];
  $step = $dec === 0 ? '1' : '0.01';
  $sym = \App\Support\Fmt::symbol();
  $canPay = in_array($a->status, ['confirmed', 'checked_in', 'completed', 'pending_payment'], true) && $balance > 0;
@endphp
<a href="{{ route('appointments.index') }}" class="back-link"><x-icon name="arrow-left" :size="15" /> {{ __('Appointments') }}</a>
<div class="page-head" data-animate>
  <div><h1>{{ $a->name }} <x-appt-status :a="$a" /></h1><p>{{ \App\Support\Fmt::longDate($s) }} · {{ \App\Support\Fmt::time($s) }} – {{ \App\Support\Fmt::time($e) }} · {{ $a->staff?->name }}</p></div>
  <div class="page-actions">
    <a class="btn btn-secondary" href="{{ route('appointments.invoice', $a) }}" target="_blank" rel="noopener"><x-icon name="file-text" :size="16" /> {{ __('Invoice') }}</a>
    @if ($a->status === 'pending_payment')
      <form method="POST" action="{{ route('appointments.confirm', $a) }}">@csrf<button class="btn btn-secondary" type="submit"><x-icon name="check" :size="16" /> {{ __('Confirm without payment') }}</button></form>
    @endif
    @if ($a->status === 'confirmed')
      <form method="POST" action="{{ route('appointments.checkin', $a) }}">@csrf<button class="btn btn-primary" type="submit"><x-icon name="user-check" :size="16" /> {{ __('Check in') }}</button></form>
    @endif
  </div>
</div>

@if ($a->refund_due_cents > 0)
  <div class="callout warn" style="margin-bottom:18px" data-animate>
    <x-icon name="banknote" :size="20" />
    <div style="flex:1"><b>{{ __('Refund due in person: :amount', ['amount' => $m($a->refund_due_cents)]) }}</b><br>{{ __('This client paid at the salon and cancelled. Hand the cash back, then record it.') }}</div>
    <form method="POST" action="{{ route('payments.refund-settled', $a) }}" data-confirm="{{ __('Record that you handed :amount back to the client?', ['amount' => $m($a->refund_due_cents)]) }}" data-confirm-tone="primary" data-confirm-label="{{ __('Yes, refund recorded') }}">@csrf<button class="btn btn-primary btn-sm" type="submit">{{ __('Mark as refunded') }}</button></form>
  </div>
@endif

<div class="grid grid-main">
  <div class="stack">
    <section class="card card-pad" data-animate style="--i:1">
      <h3>{{ __('Booking details') }}</h3>
      <dl class="dl mt-4">
        <dt>{{ __('Client') }}</dt><dd>@if ($a->client_id && auth()->user()->hasAnyRole(['owner', 'reception']))<a class="card-link" href="{{ route('clients.show', $a->client_id) }}">{{ $a->name }}</a>@else{{ $a->name }}@endif</dd>
        <dt>{{ __('Phone') }}</dt><dd><a href="tel:{{ $a->phone }}">{{ $a->phone }}</a></dd>
        @if ($a->email)<dt>{{ __('Email') }}</dt><dd>{{ $a->email }}</dd>@endif
        <dt>{{ __('When') }}</dt><dd>{{ __(':date at :time', ['date' => \App\Support\Fmt::shortLongDate($s), 'time' => \App\Support\Fmt::time($s)]) }}</dd>
        <dt>{{ __('Duration') }}</dt><dd>{{ \App\Models\Service::durationLabel($a->durationMinutes()) }}</dd>
        <dt>{{ __('Staff') }}</dt><dd>{{ $a->staff?->name }}</dd>
        <dt>{{ __('Payment') }}</dt><dd>{{ $a->payment_mode === 'online' ? ($a->isFullOnline() ? __('Online (paid in full)') : __('Online (deposit)')) : __('Pay at the salon') }}</dd>
        <dt>{{ __('Booked') }}</dt><dd>{{ $a->source === 'online' ? __('Online') : __('By the front desk') }}</dd>
        @if ($a->notes)<dt>{{ __('Notes') }}</dt><dd style="text-align:left;white-space:pre-line">{{ $a->notes }}</dd>@endif
      </dl>
      <div class="table-wrap mt-6">
        <table class="table">
          <thead><tr><th>{{ __('Service') }}</th><th>{{ __('Duration') }}</th><th class="text-right">{{ __('Price') }}</th></tr></thead>
          <tbody>
            @foreach ($a->lines as $l)<tr><td>{{ $l->name }}</td><td>{{ \App\Models\Service::durationLabel($l->duration_minutes) }}</td><td class="text-right nowrap">{{ $m($l->price_cents) }}</td></tr>@endforeach
            <tr><td colspan="2"><b>{{ __('Total') }}</b></td><td class="text-right nowrap"><b>{{ $m($a->total_cents) }}</b></td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="card" data-animate style="--i:2">
      <div class="card-head"><div><h3>{{ __('Payments') }}</h3><p>{{ __('Everything received and refunded for this booking.') }}</p></div></div>
      @if ($a->payments->count())
        <div class="table-wrap"><table class="table responsive">
          <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Method') }}</th><th>{{ __('Reference') }}</th><th class="text-right">{{ __('Amount') }}</th><th><span class="sr-only">{{ __('Receipt') }}</span></th></tr></thead>
          <tbody>
            @foreach ($a->payments as $p)
              <tr>
                <td data-label="{{ __('Date') }}" class="nowrap">{{ \App\Support\Fmt::dateTime(\App\Support\SalonTime::local($p->paid_at)) }}</td>
                <td data-label="{{ __('Type') }}"><span class="badge plain {{ $p->isRefund() ? 'badge-danger' : 'badge-success' }}">{{ \App\Models\Payment::kindLabels()[$p->kind] ?? $p->kind }}</span></td>
                <td data-label="{{ __('Method') }}">{{ \App\Models\Payment::methodLabel($p->method) }}</td>
                <td data-label="{{ __('Reference') }}" class="muted">{{ $p->reference && !str_starts_with($p->reference, 'op:') && !str_starts_with($p->reference, 'olr:') ? $p->reference : ($p->note ?: '') }}</td>
                <td data-label="{{ __('Amount') }}" class="text-right nowrap" style="{{ $p->isRefund() ? 'color:var(--red-600)' : '' }}">{{ $p->isRefund() ? '-' : '' }}{{ $m($p->amount_cents) }}</td>
                <td>@unless ($p->isRefund())<a class="btn btn-ghost btn-sm btn-icon" target="_blank" rel="noopener" href="{{ route('payments.receipt', $p) }}" aria-label="{{ __('Receipt') }}" title="{{ __('Receipt') }}"><x-icon name="receipt" :size="16" /></a>@endunless</td>
              </tr>
            @endforeach
          </tbody>
        </table></div>
      @else
        <x-empty-state icon="wallet" :title="__('No payments yet')" :text="$a->payment_mode === 'online' ? ($a->isFullOnline() ? __('The online payment will appear here once it is paid.') : __('The online deposit will appear here once it is paid.')) : __('Record what the client pays at the salon.')" />
      @endif
    </section>
  </div>

  <aside class="stack">
    <section class="card card-pad" data-animate style="--i:2">
      <h3>{{ __('Payment summary') }}</h3>
      <dl class="dl mt-4">
        <dt>{{ __('Total') }}</dt><dd>{{ $m($a->total_cents) }}</dd>
        @if ($a->deposit_cents > 0)<dt>{{ $a->isFullOnline() ? __('Online payment (in full)') : __('Deposit (:pct%)', ['pct' => $a->depositPercent()]) }}</dt><dd>{{ $m($a->deposit_cents) }} <span class="badge plain {{ $paid >= $a->deposit_cents ? 'badge-success' : 'badge-warning' }}" style="margin-left:6px">{{ $paid >= $a->deposit_cents ? __('Paid') : __('Pending') }}</span></dd>@endif
        <dt>{{ __('Paid so far') }}</dt><dd>{{ $m($paid) }}</dd>
        <dt><b>{{ __('Balance due') }}</b></dt><dd style="font:600 18px var(--font-display);color:{{ $balance > 0 ? 'var(--red-600)' : 'var(--green-700)' }}">{{ $m($balance) }}</dd>
      </dl>

      @if ($canPay)
        <form method="POST" action="{{ route('payments.store', $a) }}" class="mt-6" novalidate>
          @csrf
          <div class="field @error('amount') has-error @enderror"><label class="label" for="pay-amount">{{ __('Take a payment') }}</label>
            <div class="input-group"><span class="lead">{{ $sym }}</span><input class="input" id="pay-amount" type="number" step="{{ $step }}" min="0" max="{{ $balance / 100 }}" name="amount" value="{{ old('amount', \App\Support\Fmt::raw($balance / 100)) }}" required></div>
            @error('amount')<span class="error">{{ $message }}</span>@enderror</div>
          <div class="field"><label class="label" for="pay-method">{{ __('Method') }}</label>
            <select class="select" id="pay-method" name="method">@foreach (\App\Models\Payment::methodLabels() as $k => $label)<option value="{{ $k }}" @selected(old('method', 'cash') === $k)>{{ $k === 'online' ? __('Online (recorded manually)') : $label }}</option>@endforeach</select></div>
          <div class="field"><label class="label" for="pay-ref">{{ __('Reference') }} <span class="opt">{{ __('(optional)') }}</span></label><input class="input" id="pay-ref" name="reference" maxlength="120" value="{{ old('reference') }}"></div>
          <button class="btn btn-primary btn-block" type="submit"><x-icon name="banknote" :size="16" /> {{ __('Record payment') }}</button>
        </form>
      @endif

      @if (in_array($a->status, ['confirmed', 'checked_in'], true))
        <form method="POST" action="{{ route('appointments.complete', $a) }}" class="mt-4" data-confirm="{{ $balance > 0 ? __('Complete the visit? :amount is still unpaid.', ['amount' => $m($balance)]) : __('Complete the visit?') }}" data-confirm-tone="primary" data-confirm-label="{{ __('Complete') }}" data-confirm-title="{{ __('Complete appointment') }}">
          @csrf
          <button class="btn {{ $balance > 0 ? 'btn-secondary' : 'btn-primary' }} btn-block" type="submit"><x-icon name="check-circle" :size="16" /> {{ __('Complete visit') }}</button>
        </form>
      @endif
    </section>

    @if ($a->isActive())
      <section class="card card-pad" data-animate style="--i:3">
        <h3>{{ __('Cancel or no-show') }}</h3>
        <p class="muted mt-2" style="font-size:13px">{{ __('If the client cancelled today, the salon policy would give: :text', ['text' => $previewText]) }}</p>
        <details class="mt-4">
          <summary class="btn btn-secondary btn-block" style="cursor:pointer;list-style:none"><x-icon name="x" :size="16" /> {{ __('Cancel this appointment') }}</summary>
          <form method="POST" action="{{ route('appointments.cancel', $a) }}" class="mt-4" data-confirm="{{ __('Cancel this appointment?') }}" data-confirm-title="{{ __('Cancel appointment') }}" data-confirm-label="{{ __('Yes, cancel it') }}">
            @csrf
            <label class="check" style="align-items:flex-start"><input type="radio" name="mode" value="full" checked> <span><b>{{ __('Salon cancels: refund everything') }}</b><br><small class="muted">{{ $paid > 0 ? $m($paid) : __('Nothing has been paid.') }}</small></span></label>
            <label class="check mt-3" style="align-items:flex-start"><input type="radio" name="mode" value="policy"> <span><b>{{ __('Apply the cancellation policy') }}</b><br><small class="muted">{{ $previewText }}</small></span></label>
            <label class="check mt-3" style="align-items:flex-start"><input type="radio" name="mode" value="custom"> <span><b>{{ __('Refund a custom amount') }}</b></span></label>
            <div class="input-group mt-2"><span class="lead">{{ $sym }}</span><input class="input" type="number" step="{{ $step }}" min="0" max="{{ $paid / 100 }}" name="custom_amount" placeholder="0" aria-label="{{ __('Custom refund amount') }}"></div>
            <p class="help mt-2">{{ __('Money paid online goes back through the payment provider. Money paid at the salon is flagged as refund due in person.') }}</p>
            <button class="btn btn-danger btn-block mt-3" type="submit">{{ __('Cancel appointment') }}</button>
          </form>
        </details>
        @if (in_array($a->status, ['confirmed', 'checked_in'], true))
          <form method="POST" action="{{ route('appointments.noshow', $a) }}" class="mt-3" data-confirm="{{ __('Mark this client as a no-show?') }}" data-confirm-title="{{ __('No-show') }}" data-confirm-label="{{ __('Mark no-show') }}">
            @csrf<button class="btn btn-ghost btn-block" type="submit"><x-icon name="ban" :size="16" /> {{ __('Mark as no-show') }}</button>
          </form>
        @endif
      </section>
    @endif
  </aside>
</div>
@endsection

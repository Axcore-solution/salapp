@extends('layouts.public')
@section('title', __('Your appointment'))
@section('head')<meta name="robots" content="noindex, nofollow">@endsection
@section('content')
@php
  $m = fn (int $c) => \App\Support\Money::format($c / 100, $org->currency);
  $paid = max(0, $a->paidCents());
  $s = $a->localStart(); $e = $a->localEnd();
  $good = in_array($a->status, ['confirmed', 'checked_in', 'completed'], true);
  $heading = match ($a->status) {
    'cancelled' => __('Appointment cancelled'), 'completed' => __('Thank you for visiting'), 'no_show' => __('Appointment missed'),
    'expired' => __('This booking was not completed'), 'pending_payment' => __('Waiting for your payment'), default => __('You are booked in'),
  };
@endphp
<div style="max-width:600px;margin:0 auto">
  <section class="card card-pad" data-animate style="text-align:center">
    <div style="width:70px;height:70px;border-radius:22px;display:grid;place-items:center;margin:0 auto 14px;background:{{ $good ? 'var(--green-50)' : ($a->status === 'pending_payment' ? 'var(--amber-50)' : 'var(--red-50)') }};color:{{ $good ? 'var(--green-700)' : ($a->status === 'pending_payment' ? 'var(--amber-700)' : 'var(--red-600)') }}"><x-icon :name="$good ? 'check' : ($a->status === 'pending_payment' ? 'hourglass' : 'x')" :size="34" :stroke="2.6" /></div>
    <h1 style="font-size:22px">{{ $heading }}</h1>
    @if ($good && $a->status === 'confirmed')<p class="muted mt-1">{{ __('We look forward to seeing you, :name.', ['name' => $a->name]) }}</p>@endif
    @if ($a->status === 'pending_payment')<p class="muted mt-1">{{ __('Your time is held for a few minutes while the payment completes. If you already paid, this page updates in a moment.') }}</p>@endif
    @if (session('status_detail'))<div class="callout info mt-4" style="text-align:left"><x-icon name="info" :size="18" /><div>{{ session('status_detail') }}</div></div>@endif

    <dl class="dl mt-6" style="text-align:left;background:var(--ink-50);padding:16px 18px;border-radius:14px">
      <dt>{{ __('When') }}</dt><dd>{{ __(':date at :time', ['date' => \App\Support\Fmt::shortLongDate($s), 'time' => \App\Support\Fmt::time($s)]) }} - {{ \App\Support\Fmt::time($e) }}</dd>
      <dt>{{ __('Services') }}</dt><dd>{{ $a->lines->pluck('name')->implode(', ') }}</dd>
      <dt>{{ __('With') }}</dt><dd>{{ $a->staff?->name }}</dd>
      <dt>{{ __('Where') }}</dt><dd>{{ $org->name }}{{ $org->address ? ', '.$org->address : '' }}</dd>
      <dt>{{ __('Total') }}</dt><dd>{{ $m($a->total_cents) }}</dd>
      @if ($a->payment_mode === 'online' && $a->deposit_cents > 0)
        <dt>{{ $a->isFullOnline() ? __('Paid online (in full)') : __('Paid online') }}</dt><dd>{{ $m($paid) }}</dd>
        @if (in_array($a->status, ['confirmed', 'checked_in'], true) && (! $a->isFullOnline() || $a->balanceCents() > 0))<dt>{{ __('Due at the salon') }}</dt><dd>{{ $m($a->balanceCents()) }}</dd>@endif
      @elseif (in_array($a->status, ['confirmed', 'checked_in'], true))
        <dt>{{ __('Payment') }}</dt><dd>{{ __('Pay at the salon') }}</dd>
      @endif
      @if ($a->refund_due_cents > 0)<dt>{{ __('Refund') }}</dt><dd>{{ __(':amount refunded in person at the salon', ['amount' => $m($a->refund_due_cents)]) }}</dd>@endif
    </dl>

    @if ($a->isActive())
      <div style="margin-top:20px"><span class="label" style="display:block;margin-bottom:10px">{{ __('Add to your calendar') }}</span>
        <div class="page-actions" style="justify-content:center">
          <a class="btn btn-secondary" href="{{ $google }}" target="_blank" rel="noopener"><x-icon name="calendar" :size="16" /> Google</a>
          <a class="btn btn-secondary" href="{{ $outlook }}" target="_blank" rel="noopener"><x-icon name="calendar" :size="16" /> Outlook</a>
          <a class="btn btn-secondary" href="{{ route('appointments.public.ics', $a->token) }}"><x-icon name="download" :size="16" /> {{ __('Apple / .ics') }}</a>
        </div></div>
    @endif

    @if ($canCancel)
      <div class="callout warn mt-6" style="text-align:left"><x-icon name="info" :size="18" /><div><b>{{ __('If you cancel now') }}</b><br>{{ $previewText }}@if ($settings->refund_policy_text)<br><span class="muted">{{ $settings->refund_policy_text }}</span>@endif</div></div>
      <form method="POST" action="{{ route('appointments.public.cancel', $a->token) }}" class="mt-4"
        data-confirm="{{ $previewText }}" data-confirm-title="{{ __('Cancel your appointment?') }}" data-confirm-label="{{ __('Yes, cancel it') }}">
        @csrf<button class="btn btn-ghost btn-sm" type="submit" style="color:var(--red-600)">{{ __('Cancel appointment') }}</button>
      </form>
    @endif
    <p class="mt-6"><a class="card-link" href="{{ route('salon.public', $org->slug) }}">{{ __('Book another appointment') }} <x-icon name="arrow-right" :size="15" /></a></p>
  </section>
</div>
@endsection

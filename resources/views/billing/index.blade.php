@extends('layouts.app')
@section('title', __('Billing'))
@section('content')
@php
  $providerLabel = fn ($p) => $p === 'stripe' ? __('Card (Stripe)') : ($p === 'paypal' ? 'PayPal' : null);
  $endsOn = $subscription && $subscription->cancel_at_period_end && $subscription->renews_at;
  $trialDays = $subscription && $subscription->status === 'trialing' && $subscription->trial_ends_at ? max(0, (int) ceil(now()->diffInDays($subscription->trial_ends_at, false))) : null;
  $planName = fn ($p) => ['monthly' => __('Monthly plan'), 'yearly' => __('Yearly plan')][$p] ?? ucfirst((string) $p);
  $statusName = fn ($s) => ['trialing' => __('Trial'), 'active' => __('Active'), 'past_due' => __('Past due'), 'cancelled' => __('Cancelled'), 'expired' => __('Expired')][$s] ?? ucfirst((string) $s);
  $features = [__('Unlimited staff, services and clients'), __('Online booking page with deposits and refunds'), __('Calendar, reminders and receipts'), __('Accounting, reports and exports'), __('Email support from the team that built it')];
@endphp
<div class="page-head" data-animate>
  <div><h1>{{ __('Billing') }}</h1><p>{{ __('Your Salapp subscription.') }}</p></div>
</div>

@if (session('subscription_expired'))
  <div class="callout danger" data-animate style="margin-bottom:18px"><x-icon name="lock" :size="20" /><div>@if ($subscription && $subscription->status === 'trialing')<b>{{ __('Your free trial has ended.') }}</b> {{ __('Choose a plan below to continue. Your data is kept: nothing has been deleted.') }}@else<b>{{ __('Your subscription has ended.') }}</b> {{ __('Choose a plan below to get your salon back online.') }}@endif</div></div>
@endif

<div class="grid grid-main">
  <section class="card card-pad" data-animate style="--i:1">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
      <div>
        <span class="faint" style="font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase">{{ __('Current plan') }}</span>
        <h2 style="font-size:22px;margin-top:4px">{{ $subscription ? $planName($subscription->plan) : __('No plan') }}</h2>
      </div>
      @if ($subscription)<span class="badge {{ $subscription->isActive() ? 'badge-success' : 'badge-warning' }}">{{ $statusName($subscription->status) }}</span>@endif
    </div>
    @if ($subscription && $subscription->status === 'trialing' && $subscription->trial_ends_at && $subscription->trial_ends_at->isPast())
      <p class="muted mt-4">{{ __('Your free trial ended on :date.', ['date' => \App\Support\Fmt::date($subscription->trial_ends_at)]) }}</p>
    @elseif (! is_null($trialDays))
      <div class="mt-4">
        <div style="display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:8px"><span><b>{{ \App\Support\Fmt::number($trialDays) }}</b> {{ trans_choice('{1} day left in your trial|[0,*] days left in your trial', $trialDays) }}</span><span class="muted">{{ __('Trial ends :date', ['date' => \App\Support\Fmt::date($subscription->trial_ends_at)]) }}</span></div>
        <div class="progress"><span style="width:{{ min(100, max(4, (14 - $trialDays) / 14 * 100)) }}%"></span></div>
      </div>
    @endif
    @if ($subscription && $subscription->provider && $providerLabel($subscription->provider))<p class="muted mt-4" data-billing-provider>{{ __('Paying with :provider', ['provider' => $providerLabel($subscription->provider)]) }}</p>@endif
    @if ($endsOn)<p class="muted mt-4" data-billing-ends>{{ __('Your plan ends on :date.', ['date' => \App\Support\Fmt::date($subscription->renews_at)]) }}</p>
    @elseif ($subscription?->renews_at)<p class="muted mt-4" data-billing-renews>{{ __('Renews on :date.', ['date' => \App\Support\Fmt::date($subscription->renews_at)]) }}</p>@endif
    @if ($subscription && $subscription->status === 'past_due')<div class="callout danger mt-4"><x-icon name="lock" :size="20" /><div>{{ __('Your last payment did not go through. Please update your payment method.') }}</div></div>@endif
    @if ($subscription && $subscription->status === 'active' && ! $subscription->cancel_at_period_end)
      <form method="POST" action="{{ route('billing.cancel') }}" class="mt-4" data-confirm="{{ __('Your salon keeps working until the end of the period you already paid for.') }}" data-confirm-title="{{ __('Cancel your plan?') }}" data-confirm-label="{{ __('Cancel plan') }}">@csrf<button type="submit" class="btn btn-danger btn-sm">{{ __('Cancel plan') }}</button></form>
    @endif
    <div class="callout info mt-6"><x-icon name="shield" :size="20" /><div>{{ __('Payments for Salapp are handled securely by Axcore. Your clients\' payments go straight to your own Stripe or PayPal account.') }}</div></div>
  </section>

  <section class="card card-pad" data-animate style="--i:2">
    <h3>{{ __('Questions?') }}</h3>
    <p class="muted mt-2">{!! __('Write to :email or message us on WhatsApp :whatsapp.', ['email' => '<a class="card-link" href="mailto:mail@axcore.org">mail@axcore.org</a>', 'whatsapp' => '<a class="card-link" href="https://wa.me/393522011812" target="_blank" rel="noopener">+39 352 201 1812</a>']) !!}</p>
  </section>
</div>

@if (! $subscription || $subscription->status !== 'active' || $subscription->cancel_at_period_end)
  <div class="grid grid-2 mt-6">
    @foreach ([['monthly', $prices[0], false], ['yearly', $prices[1], true]] as $i => [$key, $price, $best])
      <form method="POST" action="{{ route('billing.subscribe') }}" class="card card-pad lift" data-animate style="--i:{{ $i + 3 }};{{ $best ? 'border-color:var(--indigo-300);box-shadow:var(--ring)' : '' }}">
        @csrf
        <input type="hidden" name="plan" value="{{ $key }}">
        <div style="display:flex;justify-content:space-between;align-items:center"><h3>{{ $key === 'monthly' ? __('Monthly') : __('Yearly') }}</h3>@if ($best)<span class="badge badge-info plain">{{ __('Best value') }}</span>@endif</div>
        <div style="font:600 36px/1.1 var(--font-display);margin-top:10px;letter-spacing:-.02em">{{ \Axcore\CoreSaas\Support\Currencies::format($price, $currency) }} <span class="muted" style="font:500 14px var(--font-body)">{{ $key === 'monthly' ? __('per month') : __('per year') }}</span></div>
        <p class="muted mt-2">{{ $key === 'monthly' ? __('Flexible, cancel any time.') : __('Two months free compared to monthly.') }}</p>
        <ul style="margin:16px 0 20px;padding:0;list-style:none;display:flex;flex-direction:column;gap:8px;font-size:13.5px">
          @foreach ($features as $f)<li style="display:flex;gap:8px;align-items:center"><span style="color:var(--green-700)"><x-icon name="check" :size="16" :stroke="2.4" /></span>{{ $f }}</li>@endforeach
        </ul>
        <div style="display:flex;flex-direction:column;gap:8px">
          <button type="submit" name="provider" value="stripe" class="btn {{ $best ? 'btn-primary' : 'btn-secondary' }} btn-block"><x-icon name="credit-card" :size="16" /> {{ __('Pay by card') }}</button>
          <button type="submit" name="provider" value="paypal" class="btn btn-secondary btn-block">{{ __('Pay with PayPal') }}</button>
        </div>
        <p class="muted" style="font-size:12px;margin-top:10px">{{ __('Billed in :currency.', ['currency' => $currency]) }}</p>
      </form>
    @endforeach
  </div>
@endif
@endsection

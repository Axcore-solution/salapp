@extends('layouts.app')
@section('title', __('Salon settings'))
@section('content')
@php
  $current = $organization->brandColor();
  $dec = \Axcore\CoreSaas\Support\Currencies::ALL[\App\Support\Fmt::currency()][3];
  $step = $dec === 0 ? '1' : '0.01';
  $sym = \App\Support\Fmt::symbol();
  $feeType = old('late_cancel_fee_type', $settings->late_cancel_fee_type);
  $curTz = old('timezone', $settings->timezone);
  $feeBasis = old('late_cancel_fee_basis', $settings->late_cancel_fee_basis ?: 'total');
  $payMethods = old('payment_methods', $settings->payment_methods ?: 'both');
  $payOptions = old('online_options', $settings->online_options ?: 'deposit_only');
@endphp
<div class="page-head" data-animate>
  <div><h1>{{ __('Salon settings') }}</h1><p>{{ __('Profile, booking rules, payments and your cancellation policy.') }}</p></div>
  <div class="page-actions"><a class="btn btn-secondary" href="{{ route('salon.public', $organization->slug) }}" target="_blank" rel="noopener"><x-icon name="external" :size="16" /> {{ __('View booking page') }}</a></div>
</div>

<nav class="tabs settings-tabs" aria-label="{{ __('Settings sections') }}">
  <a href="#profile">{{ __('Salon profile') }}</a><a href="#rules">{{ __('Booking rules') }}</a><a href="#payments">{{ __('Payments and policy') }}</a><a href="#refunds">{{ __('Cancellation and refunds') }}</a><a href="#gateways">{{ __('Online payments') }}</a>
</nav>

<form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="card" style="max-width:900px" data-animate style="--i:1" novalidate>
  @csrf @method('PUT')
  <div class="form-section" id="profile">
    <h3>{{ __('Salon profile') }}</h3>
    <p>{{ __('Shown on your public booking page, emails and invoices.') }}</p>
    <label class="dropzone" data-dropzone>
      <span class="preview">@if ($organization->logoUrl())<img src="{{ $organization->logoUrl() }}" alt="{{ __('Current logo') }}">@else<img hidden alt=""><span class="ph" style="color:var(--ink-300)"><x-icon name="image" :size="30" :stroke="1.6" /></span>@endif</span>
      <span style="display:flex;flex-direction:column;gap:4px"><b style="font-size:14px">{{ __('Drop your logo or') }} <span style="color:var(--indigo-600)">{{ __('browse') }}</span></b><span class="help" data-file-name>{{ __('PNG, JPG or WebP, at least 40 px.') }}</span><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only"></span>
    </label>
    @error('logo')<span class="error mt-2">{{ $message }}</span>@enderror
    @if ($organization->logoUrl())<label class="check mt-3"><input type="checkbox" name="remove_logo" value="1"> {{ __('Remove logo') }}</label>@endif

    <div class="field mt-4"><span class="label">{{ __('Brand colour') }}</span>
      <div class="swatches" data-color-sync>
        @foreach ($swatches as $hex)<label class="swatch" style="background:{{ $hex }}" title="{{ $hex }}"><input type="radio" name="_swatch" value="{{ $hex }}" @checked(strtolower($current) === $hex)><span class="sr-only">{{ $hex }}</span></label>@endforeach
        <label class="swatch-custom" style="--pick:{{ $current }}"><span class="chip" aria-hidden="true"></span><span>{{ __('Custom') }}</span><span class="hex" data-hex>{{ $current }}</span><input type="color" value="{{ $current }}" aria-label="{{ __('Custom colour') }}"></label><input type="hidden" name="brand_color" value="{{ $current }}">
      </div><span class="help">{{ __('Used for buttons on your booking page, emails and PDFs.') }}</span></div>

    <div class="fields mt-4">
      <div class="field full @error('name') has-error @enderror"><label class="label" for="name">{{ __('Salon name') }}</label><input class="input" id="name" name="name" value="{{ old('name', $organization->name) }}" required>@error('name')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field full @error('slug') has-error @enderror"><label class="label" for="slug">{{ __('Booking page address') }}</label>
        <input class="input" id="slug" name="slug" value="{{ old('slug', $organization->slug) }}" required pattern="[a-z0-9]+(-[a-z0-9]+)*">
        <span class="help">{{ url('/s') }}/{{ __('your-address') }} · {{ __('Lowercase letters, numbers and dashes. Changing it breaks links you already shared.') }}</span>@error('slug')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field @error('billing_email') has-error @enderror"><label class="label" for="billing_email">{{ __('Salon email') }}</label><input class="input" id="billing_email" type="email" name="billing_email" value="{{ old('billing_email', $organization->billing_email) }}"><span class="help">{{ __('Receives new booking emails.') }}</span>@error('billing_email')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label class="label" for="phone">{{ __('Phone') }}</label><input class="input" id="phone" type="tel" name="phone" value="{{ old('phone', $organization->phone) }}"></div>
      <div class="field full"><label class="label" for="address">{{ __('Address') }}</label><input class="input" id="address" name="address" value="{{ old('address', $organization->address) }}" placeholder="{{ __('Street, city') }}"><span class="help">{{ __('Clients get a map link on your booking page.') }}</span></div>
      <div class="field @error('notify_email') has-error @enderror"><label class="label" for="notify_email">{{ __('Extra booking alert email') }} <span class="opt">{{ __('(optional)') }}</span></label><input class="input" id="notify_email" type="email" name="notify_email" value="{{ old('notify_email', $settings->notify_email) }}">@error('notify_email')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field" style="justify-content:flex-end"><label class="check"><input type="checkbox" name="public_enabled" value="1" {{ old('public_enabled', $settings->public_enabled) ? 'checked' : '' }}> {{ __('Public booking page is on') }}</label></div>
    </div>
    <div class="fields mt-4">
      <div class="field @error('timezone') has-error @enderror"><label class="label" for="timezone">{{ __('Timezone') }}</label>
        <select class="select" id="timezone" name="timezone">@foreach ($zones as $region => $list)<optgroup label="{{ $region }}">@foreach ($list as $z)<option value="{{ $z }}" @selected($curTz === $z)>{{ str_replace('_', ' ', $z) }}</option>@endforeach</optgroup>@endforeach</select>
        <span class="help">{{ __('Opening hours, slots and every time shown to clients use this timezone.') }}</span>@error('timezone')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label class="label" for="locale">{{ __('Language') }}</label><select class="select" id="locale" name="locale">@foreach (\Axcore\CoreSaas\Support\Locales::ALL as $code => $row)<option value="{{ $code }}" @selected(old('locale', $organization->locale ?: \Axcore\CoreSaas\Support\Locales::current()) === $code)>{{ $row[0] }}</option>@endforeach</select></div>
      <div class="field"><label class="label" for="currency">{{ __('Currency') }}</label><select class="select" id="currency" name="currency">@foreach (\Axcore\CoreSaas\Support\Currencies::codes() as $code)<option value="{{ $code }}" @selected(old('currency', $organization->currency ?: 'USD') === $code)>{{ \Axcore\CoreSaas\Support\Currencies::label($code) }}</option>@endforeach</select></div>
    </div>
  </div>

  <div class="form-section" id="rules">
    <h3>{{ __('Booking rules') }}</h3>
    <p>{{ __('Bookings are confirmed automatically, no approval needed.') }}</p>
    <div class="fields">
      <div class="field"><label class="label" for="slot_step">{{ __('Time slot step') }}</label><select class="select" id="slot_step" name="slot_step">@foreach ([5, 10, 15, 20, 30, 45, 60] as $n)<option value="{{ $n }}" @selected((int) old('slot_step', $settings->slot_step) === $n)>{{ __(':n minutes', ['n' => $n]) }}</option>@endforeach</select><span class="help">{{ __('How often a new start time is offered.') }}</span></div>
      <div class="field"><label class="label" for="lead_hours">{{ __('Minimum notice (hours)') }}</label><input class="input" id="lead_hours" type="number" min="0" max="720" name="lead_hours" value="{{ old('lead_hours', $settings->lead_hours) }}"><span class="help">{{ __('Clients cannot book closer to the start than this.') }}</span></div>
      <div class="field"><label class="label" for="max_days">{{ __('Book up to (days ahead)') }}</label><input class="input" id="max_days" type="number" min="1" max="365" name="max_days" value="{{ old('max_days', $settings->max_days) }}"></div>
      <div class="field"><label class="label" for="buffer_minutes">{{ __('Buffer between appointments (minutes)') }}</label><input class="input" id="buffer_minutes" type="number" min="0" max="240" name="buffer_minutes" value="{{ old('buffer_minutes', $settings->buffer_minutes) }}"><span class="help">{{ __('Cleaning or turnover time kept free after each booking.') }}</span></div>
    </div>
  </div>

  <div class="form-section" id="payments">
    <h3>{{ __('Payments') }}</h3>
    <p>{{ __('Choose how clients can pay when they book online. Connect Stripe or PayPal below to take online payments.') }}</p>
    @unless ($onlineCurrency)
      <div class="callout warn" style="margin-bottom:14px"><x-icon name="info" :size="18" /><div>{{ __('Online payments support USD, EUR and GBP. With :currency your clients pay at the salon only.', ['currency' => $organization->currency]) }}</div></div>
    @endunless
    @if ($onlineCurrency && ! $gatewayReady)
      <div class="callout warn" id="no-gateway-warning" data-online-only {{ $payMethods === 'cash_only' ? 'hidden' : '' }} style="margin-bottom:14px"><x-icon name="info" :size="18" /><div>{{ __('Online payment is selected, but no payment provider is connected yet. Until you connect Stripe or PayPal below, your booking page only offers pay at the salon.') }}</div></div>
    @elseif (! $onlineCurrency)
      <div class="callout warn" id="no-gateway-warning" data-online-only {{ $payMethods === 'cash_only' ? 'hidden' : '' }} style="margin-bottom:14px"><x-icon name="info" :size="18" /><div>{{ __('Online payment is selected, but it is not available for :currency. Your booking page only offers pay at the salon.', ['currency' => $organization->currency]) }}</div></div>
    @endif
    <div class="fields">
      <div class="field full @error('payment_methods') has-error @enderror"><span class="label">{{ __('Accepted payment methods') }}</span>
        <label class="check"><input type="radio" name="payment_methods" value="cash_only" @checked($payMethods === 'cash_only')> {{ __('Pay at the salon only') }}</label>
        <label class="check"><input type="radio" name="payment_methods" value="online_only" @checked($payMethods === 'online_only')> {{ __('Online payment only') }}</label>
        <label class="check"><input type="radio" name="payment_methods" value="both" @checked($payMethods === 'both')> {{ __('Both: the client chooses') }}</label>
        <span class="help">{{ __('Pay at the salon never needs a deposit.') }}</span>@error('payment_methods')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field full" data-online-only @error('online_options') has-error @enderror><span class="label">{{ __('Online payment options') }}</span>
        <label class="check"><input type="radio" name="online_options" value="deposit_only" @checked($payOptions === 'deposit_only')> {{ __('Deposit only') }}</label>
        <label class="check"><input type="radio" name="online_options" value="full_only" @checked($payOptions === 'full_only')> {{ __('Full payment only') }}</label>
        <label class="check"><input type="radio" name="online_options" value="deposit_or_full" @checked($payOptions === 'deposit_or_full')> {{ __('Client chooses: deposit or full payment') }}</label>@error('online_options')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field @error('deposit_percent') has-error @enderror" data-online-only data-deposit-field><label class="label" for="deposit_percent">{{ __('Deposit (% of the total)') }}</label><input class="input" id="deposit_percent" type="number" min="1" max="99" name="deposit_percent" value="{{ old('deposit_percent', $settings->deposit_percent) }}"><span class="help">{{ __('From 1 to 99. The client pays this share online and the rest at the salon.') }}</span>@error('deposit_percent')<span class="error">{{ $message }}</span>@enderror</div>
    </div>
  </div>

  <div class="form-section" id="refunds">
    <h3>{{ __('Cancellation and refunds') }}</h3>
    <p>{{ __('Applies when a client cancels from their appointment page. Money paid online is refunded automatically; money paid at the salon is flagged as refund due in person.') }}</p>
    <div class="fields">
      <div class="field full"><label class="check"><input type="checkbox" name="refunds_enabled" value="1" {{ old('refunds_enabled', $settings->refunds_enabled) ? 'checked' : '' }}> {{ __('Offer refunds on cancellations') }}</label></div>
      <div class="field @error('refund_window_hours') has-error @enderror"><label class="label" for="refund_window_hours">{{ __('Free cancellation until (hours before)') }}</label><input class="input" id="refund_window_hours" type="number" min="0" max="2160" name="refund_window_hours" value="{{ old('refund_window_hours', $settings->refund_window_hours) }}"><span class="help">{{ __('Cancelling at least this long before the start refunds everything paid.') }}</span></div>
      <div class="field"><label class="label" for="late_cancel_fee_type">{{ __('Fee for later cancellations') }}</label>
        <select class="select" id="late_cancel_fee_type" name="late_cancel_fee_type"><option value="none" @selected($feeType === 'none')>{{ __('No fee (refund everything)') }}</option><option value="percent" @selected($feeType === 'percent')>{{ __('Percentage') }}</option><option value="fixed" @selected($feeType === 'fixed')>{{ __('Fixed amount') }}</option></select></div>
      <div class="field" data-fee="percent" {{ $feeType === 'percent' ? '' : 'hidden' }}><label class="label" for="late_cancel_fee_percent">{{ __('Fee (percent)') }}</label><input class="input" id="late_cancel_fee_percent" type="number" min="0" max="100" name="late_cancel_fee_percent" value="{{ old('late_cancel_fee_percent', $settings->late_cancel_fee_type === 'percent' ? $settings->late_cancel_fee_value : 0) }}"></div>
      <div class="field full" data-fee="percent" {{ $feeType === 'percent' ? '' : 'hidden' }}><span class="label">{{ __('Charge the late-cancel percentage on:') }}</span>
        <label class="check"><input type="radio" name="late_cancel_fee_basis" value="total" @checked($feeBasis === 'total')> {{ __('The appointment total') }}</label>
        <label class="check"><input type="radio" name="late_cancel_fee_basis" value="paid" @checked($feeBasis === 'paid')> {{ __('The amount paid') }}</label>
        <span class="help">{{ __('Either way the fee is deducted from what the client paid and never exceeds it.') }}</span></div>
      <div class="field" data-fee="fixed" {{ $feeType === 'fixed' ? '' : 'hidden' }}><label class="label" for="late_cancel_fee_amount">{{ __('Fee (fixed amount)') }}</label><div class="input-group"><span class="lead">{{ $sym }}</span><input class="input" id="late_cancel_fee_amount" type="number" step="{{ $step }}" min="0" name="late_cancel_fee_amount" value="{{ old('late_cancel_fee_amount', $settings->late_cancel_fee_type === 'fixed' ? \App\Support\Fmt::raw($settings->late_cancel_fee_value / 100) : '') }}"></div><span class="help">{{ __('The fee is deducted from what the client paid, never more than that.') }}</span></div>
      <div class="field full"><label class="check"><input type="checkbox" name="no_show_keeps_deposit" value="1" {{ old('no_show_keeps_deposit', $settings->no_show_keeps_deposit) ? 'checked' : '' }}> {{ __('Keep the deposit when a client does not show up') }}</label></div>
      <div class="field full"><label class="label" for="refund_policy_text">{{ __('Policy text shown to clients') }}</label><textarea class="textarea" id="refund_policy_text" name="refund_policy_text" rows="3" maxlength="1500" placeholder="{{ __('For example: Free cancellation up to 24 hours before your appointment.') }}">{{ old('refund_policy_text', $settings->refund_policy_text) }}</textarea></div>
    </div>
  </div>
  <div class="form-actions sticky"><button type="submit" class="btn btn-primary"><x-icon name="check" :size="17" /> {{ __('Save settings') }}</button></div>
</form>

<section class="card card-pad" id="gateways" style="max-width:900px;margin-top:18px" data-animate>
  @if ($onlineCurrency)
    @include('core-saas::partials.payment-gateways')
  @else
    <h3>{{ __('Online payments') }}</h3>
    <p class="muted mt-2">{{ __('Online payments are available for USD, EUR and GBP salons. Change your currency above to enable them. Until then your clients pay at the salon.') }}</p>
  @endif
</section>
@endsection
@push('scripts')
<script>(function(){function pay(){var m=document.querySelector('input[name=payment_methods]:checked'),o=document.querySelector('input[name=online_options]:checked');var online=m&&m.value!=='cash_only';document.querySelectorAll('[data-online-only]').forEach(function(e){e.hidden=!online});var f=document.querySelector('[data-deposit-field]');if(f)f.hidden=!(online&&o&&o.value!=='full_only')}document.querySelectorAll('input[name=payment_methods],input[name=online_options]').forEach(function(i){i.addEventListener('change',pay)});pay();})();</script>
<script>(function(){var tabs=[].slice.call(document.querySelectorAll('.settings-tabs a'));if(!tabs.length||!('IntersectionObserver' in window))return;var secs=tabs.map(function(a){return document.querySelector(a.getAttribute('href'))}).filter(Boolean);function on(id){tabs.forEach(function(a){var x=a.getAttribute('href')==='#'+id;a.classList.toggle('active',x);if(x){a.setAttribute('aria-current','true');var p=a.parentNode;if(p.scrollWidth>p.clientWidth)p.scrollTo({left:a.offsetLeft-16,behavior:'smooth'});}else a.removeAttribute('aria-current');})}var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting)on(e.target.id)})},{rootMargin:'-140px 0px -55% 0px'});secs.forEach(function(s){io.observe(s)});on(secs[0].id);})();</script>
<script>(function(){var s=document.getElementById('late_cancel_fee_type');if(!s)return;function u(){document.querySelectorAll('[data-fee]').forEach(function(e){e.hidden=e.dataset.fee!==s.value})}s.addEventListener('change',u);u();})();</script>
@endpush

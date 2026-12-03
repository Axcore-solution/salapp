@extends('layouts.public')
@section('title', __('Book online'))
@section('head')
<style>
  .sal-hero{display:grid;gap:22px;grid-template-columns:1fr;align-items:center;margin-bottom:22px;border-radius:var(--radius-xl);padding:26px;color:#fff;background:radial-gradient(80% 120% at 0% 0%,rgba(255,255,255,.12),transparent 60%),linear-gradient(135deg,var(--brand),#2a041c)}
  .sal-hero h1{color:#fff;font-size:clamp(24px,5vw,36px);overflow-wrap:anywhere}
  .sal-hero p{color:rgba(255,255,255,.8)}
  .sal-hero .meta{display:flex;flex-wrap:wrap;gap:8px 18px;margin-top:14px;font-size:14px}
  .sal-hero .meta a,.sal-hero .meta span{display:inline-flex;gap:7px;align-items:center;color:#fff;font-weight:500}
  .sal-hero .hours{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:16px;padding:14px 16px;font-size:13px}
  .sal-hero .hours h3{color:#fff;font-size:13px;margin-bottom:8px;letter-spacing:.06em;text-transform:uppercase;opacity:.85}
  .sal-hero .hours div{display:flex;justify-content:space-between;gap:12px;padding:2px 0}
  @media(min-width:860px){.sal-hero{grid-template-columns:1.4fr 1fr}}
  .sal-grid{display:grid;gap:22px;grid-template-columns:1fr;align-items:start}
  @media(min-width:960px){.sal-grid{grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr)}.sal-panel{position:sticky;top:16px}}
  .svc-cat{margin-bottom:20px}
  .svc-cat>h3{font-size:15px;margin:0 0 10px;color:var(--ink-600);text-transform:uppercase;letter-spacing:.07em;font-family:var(--font-body);font-weight:700}
  .svc{position:relative;display:flex;gap:14px;align-items:center;padding:14px 16px;margin-bottom:10px;border-radius:14px;background:#fff;border:1.5px solid var(--border);cursor:pointer;transition:border-color .18s,box-shadow .18s,transform .18s}
  .svc:hover{border-color:var(--indigo-300);transform:translateY(-1px)}
  .svc input{position:absolute;opacity:0;pointer-events:none}
  .svc .tick{flex:none;width:24px;height:24px;border-radius:8px;border:2px solid var(--border-strong);display:grid;place-items:center;color:transparent;transition:all .18s}
  .svc input:checked ~ .tick{background:var(--brand);border-color:var(--brand);color:#fff}
  .svc:has(input:checked){border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 14%,transparent)}
  .svc input:focus-visible ~ .tick{outline:2px solid var(--indigo-500);outline-offset:2px}
  .svc .nm{flex:1;min-width:0}.svc .nm b{display:block;font-weight:600}.svc .nm small{color:var(--ink-500);font-size:12.5px;display:block}
  .svc .pr{font:600 16px var(--font-display);white-space:nowrap}
  .step{margin-bottom:18px}
  .step>h4{font:600 14px var(--font-display);margin:0 0 10px;display:flex;align-items:center;gap:9px}
  .step>h4 i{font-style:normal;width:24px;height:24px;border-radius:50%;background:var(--brand);color:#fff;display:grid;place-items:center;font-size:12px}
  .step.locked{opacity:.45;pointer-events:none}
  .staff-opts{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:8px}
  .staff-opt{position:relative;display:flex;flex-direction:column;align-items:center;gap:6px;padding:12px 8px;border:1.5px solid var(--border);border-radius:12px;background:#fff;cursor:pointer;text-align:center;font-size:13px;transition:border-color .15s}
  .staff-opt input{position:absolute;opacity:0}.staff-opt:has(input:checked){border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 14%,transparent)}
  .staff-opt:has(input:focus-visible){outline:2px solid var(--indigo-500)}
  .staff-opt img,.staff-opt .avatar{width:44px;height:44px;border-radius:50%;object-fit:cover}
  .staff-opt small{color:var(--ink-400);font-size:11.5px}
  .slots{display:grid;grid-template-columns:repeat(auto-fill,minmax(82px,1fr));gap:8px;margin-top:12px;min-height:20px}
  .slot{position:relative}.slot input{position:absolute;opacity:0}.slot span{display:block;text-align:center;padding:9px 4px;border:1.5px solid var(--border);border-radius:10px;font-weight:600;font-size:13.5px;background:#fff;cursor:pointer;transition:all .15s}
  .slot input:checked + span{background:var(--brand);border-color:var(--brand);color:#fff}.slot span:hover{border-color:var(--indigo-300)}.slot input:focus-visible + span{outline:2px solid var(--indigo-500);outline-offset:2px}
  .pay-opt{display:flex;gap:12px;align-items:flex-start;padding:13px 14px;border:1.5px solid var(--border);border-radius:12px;background:#fff;cursor:pointer;margin-bottom:8px}
  .pay-opt:has(input:checked){border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 14%,transparent)}
  .pay-opt b{display:block}.pay-opt small{color:var(--ink-500);font-size:12.5px}
  .pay-note{padding:13px 14px;border:1.5px solid var(--border);border-radius:12px;background:#fff;font-size:14px;margin:0}
  .sum{background:var(--ink-50);border-radius:14px;padding:14px 16px;font-size:14px;margin-bottom:16px}
  .sum .row2{display:flex;justify-content:space-between;gap:12px;padding:3px 0}.sum .tot{border-top:1px solid var(--border);margin-top:6px;padding-top:8px;font-weight:700}
  .policy{font-size:13px;color:var(--ink-600);background:var(--amber-50);border:1px solid #fbe3b4;border-radius:12px;padding:12px 14px;margin-bottom:14px}
  .hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
  .team{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px;margin-top:6px}
  .team article{display:flex;gap:12px;align-items:center;padding:12px;background:#fff;border:1px solid var(--border);border-radius:14px}
  .team img,.team .avatar{width:52px;height:52px;border-radius:14px;object-fit:cover;flex:none}
  .team b{display:block}.team small{color:var(--ink-500);font-size:12.5px}
</style>
@endsection
@section('content')
@php
  $addr = $org->address;
  $mapUrl = $addr ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(trim($org->name.' '.$addr)) : null;
  $hasMenu = $categories->isNotEmpty() || $loose->isNotEmpty();
  $oldServices = array_map('intval', (array) old('services', []));
  $money = fn ($c) => \App\Support\Money::format($c / 100);
@endphp
<section class="sal-hero" data-animate>
  <div>
    <h1>{{ $org->name }}</h1>
    <p>{{ __('Book your appointment online in a few clicks.') }}</p>
    <div class="meta">
      @if ($addr)<a href="{{ $mapUrl }}" target="_blank" rel="noopener"><x-icon name="building" :size="16" /> {{ $addr }}</a>@endif
      @if ($org->phone)<a href="tel:{{ $org->phone }}"><x-icon name="phone" :size="16" /> {{ $org->phone }}</a>@endif
      @if ($mapUrl)<a href="{{ $mapUrl }}" target="_blank" rel="noopener"><x-icon name="external" :size="16" /> {{ __('Open in maps') }}</a>@endif
    </div>
  </div>
  <div class="hours"><h3>{{ __('Opening hours') }}</h3>@foreach ($hours as $day => $text)<div><span>{{ $day }}</span><b style="font-weight:600">{{ $text }}</b></div>@endforeach</div>
</section>

@if (! $hasMenu || $staff->isEmpty())
  <div class="card"><x-empty-state icon="calendar" :title="__('Online booking is not available yet')" :text="__('This salon has not published its services yet. Please call to book.')" /></div>
@else
<form method="POST" action="{{ route('salon.book', $org->slug) }}" id="book" novalidate>
  @csrf
  <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="sal-grid">
    <div>
      <h2 style="font-size:20px;margin-bottom:6px">{{ __('Services') }}</h2>
      <p class="muted" style="margin-bottom:16px">{{ __('Choose one or more. We add up the time and the price.') }}</p>
      @foreach ($categories as $c)
        <div class="svc-cat"><h3>{{ $c->name }}</h3>
          @foreach ($c->services as $s)@include('public.partials.service', ['s' => $s])@endforeach
        </div>
      @endforeach
      @if ($loose->isNotEmpty())
        <div class="svc-cat"><h3>{{ __('More services') }}</h3>@foreach ($loose as $s)@include('public.partials.service', ['s' => $s])@endforeach</div>
      @endif

      <h2 style="font-size:20px;margin:26px 0 6px">{{ __('Our team') }}</h2>
      <div class="team">
        @foreach ($staff as $st)
          <article>@if ($st->photoUrl())<img src="{{ $st->photoUrl() }}" alt="">@else<x-avatar :name="$st->name" />@endif<div><b>{{ $st->name }}</b><small>{{ $st->title }}</small></div></article>
        @endforeach
      </div>
    </div>

    <aside class="card card-pad sal-panel" aria-label="{{ __('Your booking') }}">
      <h2 style="font-size:20px;margin-bottom:14px">{{ __('Your booking') }}</h2>
      @if ($errors->any())
        <div class="callout danger" role="alert" style="margin-bottom:14px"><x-icon name="alert" :size="18" /><div>{{ $errors->first() }}</div></div>
      @endif

      <div class="sum" id="sum" aria-live="polite"><span class="muted">{{ __('Choose at least one service to continue.') }}</span></div>

      <div class="step locked" id="st-staff"><h4><i>1</i> {{ __('With whom') }}</h4><div class="staff-opts" id="staff-opts"></div></div>
      <div class="step locked" id="st-date"><h4><i>2</i> {{ __('Pick a day and time') }}</h4>
        <input class="input" type="date" id="date" name="date" min="{{ $js['today'] }}" max="{{ $js['maxDate'] }}" value="{{ old('date') }}" aria-label="{{ __('Date') }}">
        <div class="slots" id="slots" role="radiogroup" aria-label="{{ __('Available times') }}" aria-live="polite"></div>
        @error('time')<span class="error">{{ $message }}</span>@enderror
        @error('date')<span class="error">{{ $message }}</span>@enderror
      </div>
      <div class="step locked" id="st-you"><h4><i>3</i> {{ __('Your details') }}</h4>
        <div class="field @error('name') has-error @enderror"><label class="label" for="b-name">{{ __('Name') }}</label><input class="input" id="b-name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field @error('phone') has-error @enderror"><label class="label" for="b-phone">{{ __('Phone') }}</label><input class="input" id="b-phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel">@error('phone')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field @error('email') has-error @enderror"><label class="label" for="b-email">{{ __('Email') }} <span class="opt">{{ __('(for your confirmation)') }}</span></label><input class="input" id="b-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
        <div class="field"><label class="label" for="b-notes">{{ __('Notes') }} <span class="opt">{{ __('(optional)') }}</span></label><textarea class="textarea" id="b-notes" name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></div>
      </div>
      <div class="step locked" id="st-pay"><h4><i>4</i> {{ __('Payment') }}</h4>
        @php
          $oldChoice = old('payment_choice', in_array('cash', $choices, true) ? 'cash' : $choices[0]);
          $payText = [
            'cash' => [__('Pay at the salon (cash)'), __('No deposit needed. Pay when you visit.')],
            'deposit' => [__('Pay a deposit now'), __('Pay a :pct% deposit now, the rest at the salon.', ['pct' => $settings->deposit_percent])],
            'full' => [__('Pay in full now'), __('Pay the full amount now. Nothing left to pay at the salon.')],
          ];
        @endphp
        @if (count($choices) === 1)
          @php $only = $choices[0]; @endphp
          <input type="hidden" name="payment_choice" value="{{ $only }}">
          @if ($only === 'cash')
            <p class="pay-note" id="pay-note"><b>{{ __('Pay at the salon') }}</b><br><span class="muted">{{ __('No payment is needed now. You pay when you visit.') }}</span></p>
          @else
            <p class="pay-note" id="pay-note" data-choice="{{ $only }}"><b data-pay-label="{{ $only }}">{{ $only === 'full' ? __('Pay in full now') : __('Pay a deposit now') }}</b><br><span class="muted">{{ $payText[$only][1] }}</span></p>
          @endif
        @else
          @foreach ($choices as $c)
            <label class="pay-opt"><input type="radio" name="payment_choice" value="{{ $c }}" {{ $oldChoice === $c ? 'checked' : '' }}><span><b data-pay-label="{{ $c }}">{{ $payText[$c][0] }}</b><small>{{ $payText[$c][1] }}</small></span></label>
          @endforeach
        @endif
        @if (count($providers) && count($choices) && $choices !== ['cash'])
          <div id="prov" style="display:none">
            @if (count($providers) > 1)
              <div class="field"><label class="label" for="provider">{{ __('Pay with') }}</label><select class="select" id="provider" name="provider">@foreach ($providers as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
            @else
              <input type="hidden" name="provider" value="{{ array_key_first($providers) }}">
            @endif
          </div>
        @endif
        @error('payment_choice')<span class="error">{{ $message }}</span>@enderror
      </div>

      @if ($settings->refund_policy_text || $settings->refunds_enabled || $settings->deposit_percent > 0)
        <div class="policy"><b>{{ __('Cancellation policy') }}</b><br>
          {{ $settings->refund_policy_text ?: ($settings->refunds_enabled ? __('Free cancellation up to :h hours before your appointment.', ['h' => $settings->refund_window_hours]) : __('Deposits are not refundable.')) }}
          @if ($settings->refunds_enabled && $settings->late_cancel_fee_type === 'percent' && $settings->late_cancel_fee_value > 0)<br><span class="muted">{{ $settings->late_cancel_fee_basis === 'paid' ? __('Late cancellation fee: :pct% of the amount you paid.', ['pct' => $settings->late_cancel_fee_value]) : __('Late cancellation fee: :pct% of the appointment total, never more than you paid.', ['pct' => $settings->late_cancel_fee_value]) }}</span>@endif</div>
      @endif
      <button type="submit" class="btn btn-primary btn-lg btn-block" id="go" disabled style="background:var(--brand)"><x-icon name="check" :size="18" /> <span id="go-t">{{ __('Confirm booking') }}</span></button>
      <p class="muted" style="font-size:12px;margin-top:10px;text-align:center">{{ __('You will get a confirmation by email and can cancel from your appointment page.') }}</p>
    </aside>
  </div>
</form>
@endif
@endsection
@section('scripts')
@if ($hasMenu && $staff->isNotEmpty())
@php
  $bookCfg = $js + ['old' => ['staff' => old('staff', 'any'), 'time' => old('time'), 'choice' => old('payment_choice')], 'locale' => \Axcore\CoreSaas\Support\Locales::htmlLang(), 'depositPct' => $settings->deposit_percent];
@endphp
<script>window.BOOK = {!! json_encode($bookCfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};</script>
<script src="/assets/booking.js?v={{ $assetVersion }}" defer></script>
@endif
@endsection

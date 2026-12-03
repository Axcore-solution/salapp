@extends('layouts.public')
@section('title', __('Book online'))
@section('hide-brand-name', '1')
@section('head')
<style>
  .sal-hero{position:relative;overflow:hidden;display:grid;gap:18px 28px;grid-template-columns:1fr;align-items:start;margin-bottom:22px;border-radius:var(--radius-xl);padding:24px;color:#fff;background:radial-gradient(80% 120% at 0% 0%,rgba(255,255,255,.12),transparent 60%),linear-gradient(135deg,var(--brand),#2a041c)}
  .sal-hero h1{color:#fff;font-size:clamp(24px,5vw,34px);overflow-wrap:anywhere;line-height:1.15}
  .sal-hero p{color:rgba(255,255,255,.8);margin-top:6px}
  .sal-hero .meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;font-size:13.5px}
  .sal-hero .meta a{display:inline-flex;gap:7px;align-items:center;color:#fff;font-weight:500;min-height:36px;padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16);transition:background .15s}
  .sal-hero .meta a:hover{background:rgba(255,255,255,.18)}
  .sal-hero .meta a:active{transform:scale(.98)}
  .sal-hero .hours{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:16px;padding:14px 16px;font-size:13px}
  .sal-hero .hours h3{color:#fff;font-size:12px;margin-bottom:8px;letter-spacing:.08em;text-transform:uppercase;opacity:.8;font-family:var(--font-body);font-weight:700}
  .sal-hero .hours-list div{display:flex;justify-content:space-between;gap:12px;padding:3px 0;font-variant-numeric:tabular-nums}
  .sal-hero .hours-list div.is-today{font-weight:700}
  .sal-hero .hours-list div.is-today span::after{content:" ·";opacity:.6}
  .hours-sum{display:none}
  .open-dot{width:8px;height:8px;border-radius:50%;flex:none;background:#8b90a8}
  .open-dot.on{background:#4ade80;box-shadow:0 0 0 3px rgba(74,222,128,.25)}
  @media(min-width:860px){.sal-hero{grid-template-columns:1.4fr 1fr;padding:28px}}
  @media(max-width:859px){
    .sal-hero{padding:20px 18px;gap:14px}
    .sal-hero .hours{padding:0;background:none;border:0}
    .sal-hero .hours h3{display:none}
    .hours-sum{display:flex;align-items:center;gap:10px;width:100%;min-height:48px;padding:10px 14px;border-radius:14px;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.1);color:#fff;font:inherit;font-size:13.5px;text-align:left;cursor:pointer}
    .hours-sum b{font-weight:600;flex:1;min-width:0}
    .hours-sum .more{display:inline-flex;align-items:center;gap:4px;opacity:.85;font-size:12.5px;white-space:nowrap}
    .hours-sum[aria-expanded="true"] .more svg{transform:rotate(180deg)}
    .sal-hero .hours:not(.open) .hours-list{display:none}
    .sal-hero .hours-list{margin-top:8px;padding:10px 14px;border-radius:14px;background:rgba(0,0,0,.14)}
  }
  .sal-grid{display:grid;gap:22px;grid-template-columns:minmax(0,1fr);grid-template-areas:"svc" "panel" "team";align-items:start}
  .sal-svc{grid-area:svc;min-width:0}.sal-panel{grid-area:panel;min-width:0}.sal-team{grid-area:team;min-width:0}
  @media(min-width:960px){.sal-grid{grid-template-rows:auto 1fr;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);grid-template-areas:"svc panel" "team panel"}.sal-panel{position:sticky;top:16px;grid-row:1 / span 2}}
  .sec-h{display:flex;align-items:center;gap:10px;font-size:19px;margin-bottom:4px}
  .num{font-style:normal;flex:none;width:26px;height:26px;border-radius:50%;background:var(--brand);color:#fff;display:grid;place-items:center;font:600 12.5px var(--font-display)}
  .svc-cat{margin-bottom:18px}
  .svc-cat>h3{font-size:12.5px;margin:0 0 10px;color:var(--ink-500);text-transform:uppercase;letter-spacing:.08em;font-family:var(--font-body);font-weight:700}
  .svc{position:relative;display:flex;gap:14px;align-items:center;min-height:64px;padding:14px 16px;margin-bottom:10px;border-radius:14px;background:var(--surface);border:1.5px solid var(--border);cursor:pointer;transition:border-color .18s,box-shadow .18s,transform .12s}
  .svc:hover{border-color:var(--indigo-300)}
  .svc:active{transform:scale(.99)}
  .svc input{position:absolute;opacity:0;pointer-events:none}
  .svc .tick{flex:none;width:26px;height:26px;border-radius:8px;border:2px solid var(--border-strong);display:grid;place-items:center;color:transparent;transition:all .18s}
  .svc input:checked ~ .tick{background:var(--brand);border-color:var(--brand);color:#fff}
  .svc:has(input:checked){border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 14%,transparent);background:color-mix(in srgb,var(--brand) 4%,var(--surface))}
  .svc input:focus-visible ~ .tick{outline:2px solid var(--indigo-500);outline-offset:2px}
  .svc .nm{flex:1;min-width:0}.svc .nm b{display:block;font-weight:600}.svc .nm small{color:var(--ink-500);font-size:12.5px;display:block}
  .svc .pr{font:600 16px var(--font-display);white-space:nowrap;font-variant-numeric:tabular-nums}
  .step{margin-bottom:20px}
  .step>h4{font:600 15px var(--font-display);margin:0 0 10px;display:flex;align-items:center;gap:10px}
  .step-hint{display:none;font-size:13px;color:var(--ink-500);padding:12px 14px;border-radius:12px;border:1.5px dashed var(--border-strong)}
  .step.locked>h4{color:var(--ink-500)}
  .step.locked>h4 .num{background:var(--ink-200);color:var(--ink-600)}
  .step.locked .step-hint{display:block}
  .step.locked:not(#st-pay) .step-body{display:none}
  #st-pay.locked .step-body{opacity:.6}
  .step.done>h4 .num{background:var(--green-500)}
  .staff-opts{display:grid;grid-template-columns:repeat(auto-fill,minmax(112px,1fr));gap:8px}
  .staff-opt{position:relative;display:flex;flex-direction:column;align-items:center;gap:6px;min-height:104px;padding:12px 8px;border:1.5px solid var(--border);border-radius:14px;background:var(--surface);cursor:pointer;text-align:center;font-size:13px;transition:border-color .15s,box-shadow .15s,transform .12s}
  .staff-opt:hover{border-color:var(--indigo-300)}
  .staff-opt:active{transform:scale(.98)}
  .staff-opt input{position:absolute;opacity:0}
  .staff-opt:has(input:checked){border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 14%,transparent);background:color-mix(in srgb,var(--brand) 4%,var(--surface))}
  .staff-opt:has(input:checked)::after{content:"";position:absolute;top:8px;right:8px;width:18px;height:18px;border-radius:50%;background:var(--brand) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='3.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M20 6 9 17l-5-5'/%3E%3C/svg%3E") no-repeat center}
  .staff-opt:has(input:focus-visible){outline:2px solid var(--indigo-500);outline-offset:2px}
  .staff-opt img,.staff-opt .avatar{width:46px;height:46px;border-radius:50%;object-fit:cover}
  .staff-opt .any{display:grid;place-items:center;width:46px;height:46px;border-radius:50%;background:color-mix(in srgb,var(--brand) 12%,var(--surface));color:var(--brand)}
  .staff-opt b{font-weight:600;line-height:1.25;overflow-wrap:anywhere}
  .staff-opt small{color:var(--ink-400);font-size:11.5px;line-height:1.2}
  .days{display:flex;gap:8px;overflow-x:auto;padding:2px 2px 8px;margin:0 -2px;scroll-snap-type:x proximity;scrollbar-width:thin;-webkit-overflow-scrolling:touch}
  .day{flex:0 0 62px;scroll-snap-align:start;display:flex;flex-direction:column;align-items:center;gap:1px;min-height:64px;padding:8px 4px;border-radius:14px;border:1.5px solid var(--border);background:var(--surface);cursor:pointer;font:inherit;color:var(--ink-500);font-size:11.5px;font-weight:600;text-transform:capitalize;transition:border-color .15s,background .15s,transform .12s}
  .day b{font:600 18px var(--font-display);color:var(--ink-900);font-variant-numeric:tabular-nums}
  .day small{font-size:10.5px;font-weight:600;color:var(--ink-400);text-transform:capitalize}
  .day:hover{border-color:var(--indigo-300)}
  .day:active{transform:scale(.97)}
  .day[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:rgba(255,255,255,.85)}
  .day[aria-pressed="true"] b,.day[aria-pressed="true"] small{color:#fff}
  .day.is-closed{opacity:.45;text-decoration:line-through}
  .other-date{display:flex;align-items:center;gap:10px;margin-top:6px;font-size:13px;font-weight:600;color:var(--ink-600)}
  .other-date .input{flex:1;max-width:220px}
  .slots{display:grid;grid-template-columns:repeat(auto-fill,minmax(88px,1fr));gap:8px;margin-top:14px;min-height:20px}
  .slots .grp{grid-column:1/-1;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-400);margin-top:6px}
  .slots .grp:first-child{margin-top:0}
  .slots .msg{grid-column:1/-1;font-size:13.5px;color:var(--ink-500);padding:12px 14px;border-radius:12px;background:var(--ink-50)}
  .slot{position:relative}.slot input{position:absolute;opacity:0}
  .slot span{display:flex;align-items:center;justify-content:center;min-height:48px;text-align:center;padding:8px 4px;border:1.5px solid var(--border);border-radius:12px;font-weight:600;font-size:14px;background:var(--surface);cursor:pointer;font-variant-numeric:tabular-nums;transition:border-color .15s,background .15s,transform .12s}
  .slot span:hover{border-color:var(--indigo-300)}
  .slot span:active{transform:scale(.97)}
  .slot input:checked + span{background:var(--brand);border-color:var(--brand);color:#fff;box-shadow:0 8px 18px -10px var(--brand)}
  .slot input:focus-visible + span{outline:2px solid var(--indigo-500);outline-offset:2px}
  .pay-opt{display:flex;gap:12px;align-items:flex-start;padding:13px 14px;border:1.5px solid var(--border);border-radius:12px;background:var(--surface);cursor:pointer;margin-bottom:8px}
  .pay-opt input{margin-top:2px;accent-color:var(--brand)}
  .pay-opt:has(input:checked){border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 14%,transparent)}
  .pay-opt b{display:block}.pay-opt small{color:var(--ink-500);font-size:12.5px}
  .pay-note{padding:13px 14px;border:1.5px solid var(--border);border-radius:12px;background:var(--surface);font-size:14px;margin:0}
  .sum{background:var(--ink-50);border-radius:14px;padding:14px 16px;font-size:14px;margin-bottom:18px;font-variant-numeric:tabular-nums}
  .sum .row2{display:flex;justify-content:space-between;gap:12px;padding:3px 0}.sum .tot{border-top:1px solid var(--border);margin-top:6px;padding-top:8px;font-weight:700}
  .sum .when{display:flex;align-items:center;gap:8px;margin-top:8px;padding-top:8px;border-top:1px dashed var(--border-strong);font-weight:600;color:var(--ink-800)}
  .policy{font-size:13px;color:var(--warn-tx);background:var(--amber-50);border:1px solid var(--warn-bd);border-radius:12px;padding:12px 14px;margin-bottom:14px}
  .policy .muted{color:inherit;opacity:.8}
  .hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
  .team{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px;margin-top:10px}
  .team article{display:flex;gap:12px;align-items:center;padding:12px;background:var(--surface);border:1px solid var(--border);border-radius:14px}
  .team img,.team .avatar{width:52px;height:52px;border-radius:14px;object-fit:cover;flex:none}
  .team b{display:block}.team small{color:var(--ink-500);font-size:12.5px}
  #st-you .field + .field{margin-top:12px}
  .book-bar{display:none}
  @media(max-width:959px){
    .book-bar{position:fixed;left:0;right:0;bottom:0;z-index:60;display:flex;align-items:center;gap:12px;padding:12px 16px calc(12px + env(safe-area-inset-bottom));background:color-mix(in srgb,var(--surface) 94%,transparent);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-top:1px solid var(--border);box-shadow:0 -12px 28px -18px rgba(15,18,40,.35);transform:translateY(110%);transition:transform .25s var(--ease)}
    .book-bar.show{transform:none}
    .book-bar .bb-sum{flex:1;min-width:0;line-height:1.25}
    .book-bar .bb-sum b{display:block;font:600 18px var(--font-display);font-variant-numeric:tabular-nums}
    .book-bar .bb-sum small{display:block;font-size:12.5px;color:var(--ink-500);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .book-bar .btn{flex:none;max-width:62%;white-space:normal;line-height:1.2;background:var(--brand)}
    body.has-book-bar .pub-foot{padding-bottom:110px}
  }
  html[data-theme="dark"] .slot input:checked + span,html[data-theme="dark"] .day[aria-pressed="true"]{background:var(--accent-fill);border-color:var(--indigo-500)}
  html[data-theme="dark"] .svc input:checked ~ .tick,html[data-theme="dark"] .num{background:var(--accent-fill)}
  html[data-theme="dark"] .staff-opt .any{background:var(--indigo-50);color:var(--indigo-600)}
  html[data-theme="dark"] .book-bar .btn{background:var(--accent-fill)}
</style>
@endsection
@section('content')
@php
  $addr = $org->address;
  $mapUrl = $addr ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(trim($org->name.' '.$addr)) : null;
  $hasMenu = $categories->isNotEmpty() || $loose->isNotEmpty();
  $oldServices = array_map('intval', (array) old('services', []));
  $money = fn ($c) => \App\Support\Money::format($c / 100);
  $dayLabels = \App\Models\Staff::dayLabels();
  $todayKey = strtolower(\App\Support\SalonTime::today($org)->format('D'));
  $todayLabel = $dayLabels[$todayKey] ?? null;
  $todayHours = $todayLabel ? ($hours[$todayLabel] ?? null) : null;
  $closedToday = $todayHours === null || $todayHours === __('Closed');
  $closedDows = collect(array_keys($dayLabels))->filter(fn ($k) => ($hours[$dayLabels[$k]] ?? __('Closed')) === __('Closed'))->map(fn ($k) => ['sun' => 0, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6][$k])->values()->all();
@endphp
<section class="sal-hero" data-animate>
  <div>
    <h1>{{ $org->name }}</h1>
    <p>{{ __('Book your appointment online in a few clicks.') }}</p>
    @if ($addr || $org->phone)
      <div class="meta">
        @if ($addr)<a href="{{ $mapUrl }}" target="_blank" rel="noopener"><x-icon name="building" :size="16" /> {{ $addr }}</a>@endif
        @if ($org->phone)<a href="tel:{{ $org->phone }}"><x-icon name="phone" :size="16" /> {{ $org->phone }}</a>@endif
      </div>
    @endif
  </div>
  <div class="hours" id="hours">
    <button type="button" class="hours-sum" aria-expanded="false" aria-controls="hours-list">
      <span class="open-dot {{ $closedToday ? '' : 'on' }}" aria-hidden="true"></span>
      <b>{{ $closedToday ? __('Closed today') : __('Today: :hours', ['hours' => $todayHours]) }}</b>
      <span class="more">{{ __('All hours') }} <x-icon name="chevron-down" :size="14" /></span>
    </button>
    <h3>{{ __('Opening hours') }}</h3>
    <div class="hours-list" id="hours-list">@foreach ($hours as $day => $text)<div class="{{ $day === $todayLabel ? 'is-today' : '' }}"><span>{{ $day }}</span><b style="font-weight:600">{{ $text }}</b></div>@endforeach</div>
  </div>
</section>

@if (! $hasMenu || $staff->isEmpty())
  <div class="card"><x-empty-state icon="calendar" :title="__('Online booking is not available yet')" :text="__('This salon has not published its services yet. Please call to book.')">@if ($org->phone)<a class="btn btn-primary" href="tel:{{ $org->phone }}" style="background:var(--brand)"><x-icon name="phone" :size="17" /> {{ __('Call the salon') }}</a>@endif</x-empty-state></div>
@else
<form method="POST" action="{{ route('salon.book', $org->slug) }}" id="book" novalidate>
  @csrf
  <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="sal-grid">
    <div class="sal-svc" id="st-svc">
      <h2 class="sec-h"><i class="num">1</i> {{ __('Services') }}</h2>
      <p class="muted" style="margin-bottom:16px">{{ __('Choose one or more. We add up the time and the price.') }}</p>
      @foreach ($categories as $c)
        <div class="svc-cat"><h3>{{ $c->name }}</h3>
          @foreach ($c->services as $s)@include('public.partials.service', ['s' => $s])@endforeach
        </div>
      @endforeach
      @if ($loose->isNotEmpty())
        <div class="svc-cat"><h3>{{ __('More services') }}</h3>@foreach ($loose as $s)@include('public.partials.service', ['s' => $s])@endforeach</div>
      @endif
    </div>

    <aside class="card card-pad sal-panel" id="panel" aria-label="{{ __('Your booking') }}">
      <h2 style="font-size:19px;margin-bottom:14px">{{ __('Your booking') }}</h2>
      @if ($errors->any())
        <div class="callout danger" role="alert" style="margin-bottom:14px"><x-icon name="alert" :size="18" /><div>{{ $errors->first() }}</div></div>
      @endif

      <div class="sum" id="sum" aria-live="polite"><span class="muted">{{ __('Choose at least one service to continue.') }}</span></div>

      <div class="step locked" id="st-staff"><h4><i class="num">2</i> {{ __('With whom') }}</h4>
        <p class="step-hint">{{ __('Choose a service first.') }}</p>
        <div class="step-body"><div class="staff-opts" id="staff-opts"></div></div></div>
      <div class="step locked" id="st-date"><h4><i class="num">3</i> {{ __('Pick a day and time') }}</h4>
        <p class="step-hint">{{ __('Choose a service first.') }}</p>
        <div class="step-body">
          <div class="days" id="days" role="group" aria-label="{{ __('Date') }}"></div>
          <label class="other-date">{{ __('Other date') }} <input class="input" type="date" id="date" name="date" min="{{ $js['today'] }}" max="{{ $js['maxDate'] }}" value="{{ old('date') }}" aria-label="{{ __('Date') }}"></label>
          <div class="slots" id="slots" role="radiogroup" aria-label="{{ __('Available times') }}" aria-live="polite"></div>
          @error('time')<span class="error">{{ $message }}</span>@enderror
          @error('date')<span class="error">{{ $message }}</span>@enderror
        </div>
      </div>
      <div class="step locked" id="st-you"><h4><i class="num">4</i> {{ __('Your details') }}</h4>
        <p class="step-hint">{{ __('Choose a time first.') }}</p>
        <div class="step-body">
          <div class="field @error('name') has-error @enderror"><label class="label" for="b-name">{{ __('Name') }}</label><input class="input" id="b-name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
          <div class="field @error('phone') has-error @enderror"><label class="label" for="b-phone">{{ __('Phone') }}</label><input class="input" id="b-phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" inputmode="tel">@error('phone')<span class="error">{{ $message }}</span>@enderror</div>
          <div class="field @error('email') has-error @enderror"><label class="label" for="b-email">{{ __('Email') }} <span class="opt">{{ __('(for your confirmation)') }}</span></label><input class="input" id="b-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" inputmode="email">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
          <div class="field"><label class="label" for="b-notes">{{ __('Notes') }} <span class="opt">{{ __('(optional)') }}</span></label><textarea class="textarea" id="b-notes" name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></div>
        </div>
      </div>
      <div class="step locked" id="st-pay"><h4><i class="num">5</i> {{ __('Payment') }}</h4>
        <div class="step-body">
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
      </div>

      @if ($settings->refund_policy_text || $settings->refunds_enabled || $settings->deposit_percent > 0)
        <div class="policy"><b>{{ __('Cancellation policy') }}</b><br>
          {{ $settings->refund_policy_text ?: ($settings->refunds_enabled ? __('Free cancellation up to :h hours before your appointment.', ['h' => $settings->refund_window_hours]) : __('Deposits are not refundable.')) }}
          @if ($settings->refunds_enabled && $settings->late_cancel_fee_type === 'percent' && $settings->late_cancel_fee_value > 0)<br><span class="muted">{{ $settings->late_cancel_fee_basis === 'paid' ? __('Late cancellation fee: :pct% of the amount you paid.', ['pct' => $settings->late_cancel_fee_value]) : __('Late cancellation fee: :pct% of the appointment total, never more than you paid.', ['pct' => $settings->late_cancel_fee_value]) }}</span>@endif</div>
      @endif
      <button type="submit" class="btn btn-primary btn-lg btn-block" id="go" disabled style="background:var(--brand)"><x-icon name="check" :size="18" /> <span id="go-t">{{ __('Confirm booking') }}</span></button>
      <p class="muted" style="font-size:12px;margin-top:10px;text-align:center">{{ __('You will get a confirmation by email and can cancel from your appointment page.') }}</p>
    </aside>

    <div class="sal-team">
      <h2 class="sec-h" style="margin-top:6px">{{ __('Our team') }}</h2>
      <div class="team">
        @foreach ($staff as $st)
          <article>@if ($st->photoUrl())<img src="{{ $st->photoUrl() }}" alt="">@else<x-avatar :name="$st->name" />@endif<div><b>{{ $st->name }}</b><small>{{ $st->title }}</small></div></article>
        @endforeach
      </div>
    </div>
  </div>
  <div class="book-bar" id="book-bar" aria-live="polite">
    <div class="bb-sum"><b id="bb-total"></b><small id="bb-meta"></small></div>
    <button type="button" class="btn btn-primary btn-lg" id="bb-go"></button>
  </div>
</form>
@endif
@endsection
@section('scripts')
<script>(function(){var h=document.getElementById('hours');if(!h)return;var b=h.querySelector('.hours-sum');b.addEventListener('click',function(){var o=h.classList.toggle('open');b.setAttribute('aria-expanded',o?'true':'false');});})();</script>
@if ($hasMenu && $staff->isNotEmpty())
@php
  $bookCfg = $js + ['old' => ['staff' => old('staff', 'any'), 'time' => old('time'), 'choice' => old('payment_choice')], 'locale' => \Axcore\CoreSaas\Support\Locales::htmlLang(), 'depositPct' => $settings->deposit_percent, 'closed' => $closedDows];
@endphp
<script>window.BOOK = {!! json_encode($bookCfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};</script>
<script src="/assets/booking.js?v={{ $assetVersion }}" defer></script>
@endif
@endsection

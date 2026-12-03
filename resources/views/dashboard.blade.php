@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
@php
  $dec = \Axcore\CoreSaas\Support\Currencies::ALL[\App\Support\Fmt::currency()][3];
  $money = fn ($v) => \App\Support\Money::format($v);
  $maxTop = max(1, (int) ($topServices->max('c') ?? 1));
@endphp

<section class="hero-banner" data-animate>
  <div class="hero-row">
    <div>
      <h1>{{ $greeting }}, {{ $firstName }}</h1>
      <p>{{ __(':date at :salon', ['date' => \App\Support\Fmt::longDate($today), 'salon' => $org->name]) }}</p>
      <div class="hero-chips">
        <span class="hero-chip"><span class="dot"></span>{{ trans_choice('{0} No appointments today|{1} 1 appointment today|[2,*] :count appointments today', $todayList->whereIn('status', ['confirmed','checked_in','completed','pending_payment'])->count(), ['count' => $todayList->whereIn('status', ['confirmed','checked_in','completed','pending_payment'])->count()]) }}</span>
        @if ($next)<span class="hero-chip"><span class="dot"></span>{{ __('Next: :name at :time', ['name' => $next->name, 'time' => \App\Support\Fmt::time($next->localStart())]) }}</span>@endif
      </div>
    </div>
    <div class="page-actions">
      <a href="{{ route('appointments.create') }}" class="btn btn-teal"><x-icon name="plus" :size="17" /> {{ __('New booking') }}</a>
      <a href="{{ route('calendar') }}" class="btn" style="background:rgba(255,255,255,.1);color:#fff;border-color:rgba(255,255,255,.14)"><x-icon name="calendar" :size="17" /> {{ __('Open calendar') }}</a>
    </div>
  </div>
</section>

@if ($isOwner && (! $hasServices || ! $hasStaff || ! $hasLogo))
  <section class="card card-pad" data-animate style="--i:1;margin-bottom:18px">
    <h3>{{ __('Get your salon ready for bookings') }}</h3>
    <div class="grid grid-3 mt-4">
      <a href="{{ route('services.index') }}" class="qa"><span class="icon-chip {{ $hasServices ? 'green' : '' }}"><x-icon :name="$hasServices ? 'check' : 'scissors'" :size="18" /></span>{{ __('1. Build your services menu') }}</a>
      <a href="{{ route('staff.index') }}" class="qa"><span class="icon-chip {{ $hasStaff ? 'green' : '' }}"><x-icon :name="$hasStaff ? 'check' : 'user-check'" :size="18" /></span>{{ __('2. Add your team and their hours') }}</a>
      <a href="{{ route('settings.edit') }}" class="qa"><span class="icon-chip {{ $hasLogo ? 'green' : '' }}"><x-icon :name="$hasLogo ? 'check' : 'image'" :size="18" /></span>{{ __('3. Add your logo and share your booking link') }}</a>
    </div>
  </section>
@endif

<div class="grid grid-4 kpis" style="margin-bottom:18px">
  <x-kpi :label="__('Bookings today')" :value="$bookingsToday" icon="calendar" tone="indigo" :i="1" :href="route('calendar')" />
  <x-kpi :label="__('Bookings this week')" :value="$bookingsWeek" icon="list" tone="teal" :i="2" :href="route('appointments.index')" />
  @unless ($staffOnly)
    @if ($isOwner)
      <x-kpi :label="__('Revenue this month')" :value="$revThis" :money="true" :decimals="$dec" icon="dollar" tone="green" :i="3" :delta="$revDelta" :href="route('accounting.index')" />
    @else
      <x-kpi :label="__('Outstanding balances')" :value="$outstanding" :money="true" :decimals="$dec" icon="hourglass" tone="amber" :i="3" />
    @endif
    <x-kpi :label="__('Deposits held')" :value="$held" :money="true" :decimals="$dec" icon="wallet" tone="indigo" :i="4" :hint="__('Paid for upcoming appointments')" />
  @endunless
</div>
@if ($isOwner)
  <div class="grid grid-4 kpis" style="margin-bottom:18px">
    <x-kpi :label="__('Outstanding balances')" :value="$outstanding" :money="true" :decimals="$dec" icon="hourglass" tone="amber" :i="5" :hint="__('Owed for visits already done')" />
    <x-kpi :label="__('New clients this month')" :value="$newClients" icon="user-plus" tone="green" :i="6" />
    <x-kpi :label="__('Returning clients')" :value="$returning" icon="users" tone="teal" :i="7" />
  </div>
@endif

<div class="grid grid-main" style="margin-bottom:18px">
  <section class="card" data-animate style="--i:5">
    <div class="card-head"><div><h3>{{ __('Today') }}</h3><p>{{ $staffOnly ? __('Your appointments for today') : __('Everyone\'s appointments for today') }}</p></div><a href="{{ route('calendar', ['view' => 'staff']) }}" class="card-link">{{ __('Full calendar') }} <x-icon name="arrow-right" :size="15" /></a></div>
    <div class="list">
      @forelse ($todayList as $a)
        <a class="list-item" href="{{ route('appointments.show', $a) }}" style="{{ in_array($a->status, ['cancelled','no_show']) ? 'opacity:.55' : '' }}">
          <div style="width:68px;flex:none"><b style="font:600 14px var(--font-display)">{{ \App\Support\Fmt::time($a->localStart()) }}</b><small class="faint" style="display:block;font-size:11px">{{ \App\Models\Service::durationLabel($a->durationMinutes()) }}</small></div>
          <span style="width:8px;height:38px;border-radius:6px;background:{{ $a->staff?->color ?? '#7a1f56' }};flex:none" aria-hidden="true"></span>
          <div class="grow"><b>{{ $a->name }}</b><small>{{ $a->serviceNames() }} · {{ $a->staff?->name }}</small></div>
          <x-appt-status :a="$a" />
        </a>
      @empty
        <x-empty-state icon="calendar" :title="__('Nothing booked today')" :text="__('New bookings will show up here.')"><a href="{{ route('appointments.create') }}" class="btn btn-primary"><x-icon name="plus" :size="17" /> {{ __('New booking') }}</a></x-empty-state>
      @endforelse
    </div>
  </section>
  <section class="card" data-animate style="--i:6">
    <div class="card-head"><div><h3>{{ __('Bookings per day') }}</h3><p>{{ __('The last 6 days and the next 7') }}</p></div></div>
    <div class="card-body"><x-bar-chart :money="false" :height="230" :labels="$perDay['labels']" :series="[['name' => __('Bookings'), 'color' => '#7a1f56', 'values' => $perDay['values']]]" /></div>
  </section>
</div>

@unless ($staffOnly)
<div class="grid grid-2">
  <section class="card" data-animate style="--i:7">
    <div class="card-head"><div><h3>{{ __('Top services') }}</h3><p>{{ __('Last 30 days') }}</p></div></div>
    <div class="list">
      @forelse ($topServices as $s)
        <div class="list-item" style="display:block">
          <div style="display:flex;justify-content:space-between;gap:10px;margin-bottom:6px"><b>{{ $s->name }}</b><span class="muted">{{ trans_choice('{1} 1 booking|[2,*] :count bookings', $s->c, ['count' => $s->c]) }}</span></div>
          <div class="progress"><span style="width:{{ round($s->c / $maxTop * 100) }}%"></span></div>
        </div>
      @empty
        <x-empty-state icon="chart" :title="__('No data yet')" :text="__('Your most booked services will appear here.')" />
      @endforelse
    </div>
  </section>
  <section class="card" data-animate style="--i:8">
    <div class="card-head"><div><h3>{{ __('Clients this month') }}</h3><p>{{ __('New versus returning') }}</p></div><a href="{{ route('clients.index') }}" class="card-link">{{ __('All clients') }} <x-icon name="arrow-right" :size="15" /></a></div>
    <div class="card-body">
      @if ($newClients + $returning > 0)
        <x-donut :segments="[['label' => __('New'), 'value' => $newClients, 'color' => '#b05e45'], ['label' => __('Returning'), 'value' => $returning, 'color' => '#7a1f56']]" :center-value="$newClients + $returning" :center-label="__('clients')" />
      @else
        <x-empty-state icon="users" :title="__('No clients booked yet this month')" />
      @endif
      <div class="field mt-4"><span class="label">{{ __('Your public booking link') }}</span>
        <div style="display:flex;gap:8px"><input class="input" style="height:38px" readonly value="{{ route('salon.public', $slug) }}" onclick="this.select()" aria-label="{{ __('Your public booking link') }}"><a class="btn btn-secondary btn-sm" style="height:38px" href="{{ route('salon.public', $slug) }}" target="_blank" rel="noopener" aria-label="{{ __('Open') }}"><x-icon name="external" :size="15" /></a></div></div>
    </div>
  </section>
</div>
@endunless
@endsection

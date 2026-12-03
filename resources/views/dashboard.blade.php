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
  @php
    $steps = [
      [$hasServices, route('services.index'), 'scissors', __('Build your services menu')],
      [$hasStaff, route('staff.index'), 'user-check', __('Add your team and their hours')],
      [$hasLogo, route('settings.edit'), 'image', __('Add your logo and share your booking link')],
    ];
    $doneN = collect($steps)->filter(fn ($x) => $x[0])->count();
  @endphp
  <section class="card setup" id="setup-card" data-animate style="--i:1" aria-label="{{ __('Get your salon ready for bookings') }}">
    <div class="setup-ring" style="--p:{{ round($doneN / 3 * 100) }}" aria-hidden="true"><b>{{ $doneN }}/3</b></div>
    <div class="setup-main">
      <h3>{{ __('Get your salon ready for bookings') }}</h3>
      <p>{{ __(':done of :total steps done', ['done' => $doneN, 'total' => 3]) }}</p>
      <div class="setup-steps">
        @foreach ($steps as [$ok, $href, $icon, $text])
          @if ($ok)
            <span class="setup-step done"><span class="ic"><x-icon name="check" :size="13" :stroke="2.6" /></span>{{ $text }}</span>
          @else
            <a class="setup-step" href="{{ $href }}"><span class="ic"><x-icon :name="$icon" :size="13" /></span>{{ $text }}</a>
          @endif
        @endforeach
      </div>
    </div>
    <button type="button" class="btn btn-ghost btn-icon btn-sm setup-x" data-dismiss-setup aria-label="{{ __('Hide for now') }}" title="{{ __('Hide for now') }}"><x-icon name="x" :size="17" /></button>
  </section>
  <script>(function(){try{if(localStorage.getItem('salapp-setup-hidden')==='{{ $doneN }}'){document.getElementById('setup-card').hidden=true;}}catch(e){}var b=document.querySelector('[data-dismiss-setup]');if(b)b.addEventListener('click',function(){try{localStorage.setItem('salapp-setup-hidden','{{ $doneN }}');}catch(e){}document.getElementById('setup-card').hidden=true;});})();</script>
@endif

@php
  $tiles = [];
  $tiles[] = ['label' => __('Bookings today'), 'value' => $bookingsToday, 'icon' => 'calendar', 'tone' => 'indigo', 'href' => route('calendar'),
    'hint' => $stillToCome > 0 ? trans_choice('{1} 1 still to come|[2,*] :count still to come', $stillToCome, ['count' => $stillToCome]) : ($bookingsToday > 0 ? __('All done for today') : __('Nothing booked yet'))];
  $tiles[] = ['label' => __('Bookings this week'), 'value' => $bookingsWeek, 'icon' => 'list', 'tone' => 'teal', 'href' => route('appointments.index'), 'delta' => $weekDelta, 'deltaLabel' => __('vs last week')];
  if (! $staffOnly) {
    if ($isOwner) $tiles[] = ['label' => __('Revenue this month'), 'value' => $revThis, 'money' => true, 'icon' => 'dollar', 'tone' => 'green', 'href' => route('accounting.index'), 'delta' => $revDelta];
    $tiles[] = ['label' => __('Deposits held'), 'value' => $held, 'money' => true, 'icon' => 'wallet', 'tone' => 'indigo', 'hint' => __('Paid for upcoming appointments')];
    $tiles[] = ['label' => __('Outstanding balances'), 'value' => $outstanding, 'money' => true, 'icon' => 'hourglass', 'tone' => 'amber', 'hint' => __('Owed for visits already done'), 'href' => route('appointments.index', ['range' => 'past'])];
    if ($isOwner) $tiles[] = ['label' => __('New clients this month'), 'value' => $newClients, 'icon' => 'user-plus', 'tone' => 'green', 'href' => route('clients.index'),
      'hint' => trans_choice('{0} No returning clients yet|{1} 1 returning client|[2,*] :count returning clients', $returning, ['count' => $returning])];
  }
@endphp
<div class="kpis kpis-{{ count($tiles) }}">
  @foreach ($tiles as $i => $t)
    <x-kpi :label="$t['label']" :value="$t['value']" :icon="$t['icon']" :tone="$t['tone']" :i="$i + 1" :href="$t['href'] ?? null" :money="$t['money'] ?? false" :decimals="($t['money'] ?? false) ? $dec : 0"
      :delta="$t['delta'] ?? null" :delta-label="$t['deltaLabel'] ?? null" :hint="$t['hint'] ?? null" />
  @endforeach
</div>

<div class="grid grid-main" style="margin-bottom:18px">
  <section class="card" data-animate style="--i:5">
    <div class="card-head"><div><h3>{{ __('Today') }}</h3><p>{{ $staffOnly ? __('Your appointments for today') : __('Everyone\'s appointments for today') }}</p></div><a href="{{ route('calendar', ['view' => 'staff']) }}" class="card-link">{{ __('Full calendar') }} <x-icon name="arrow-right" :size="15" /></a></div>
    <div class="list">
      @forelse ($todayList as $a)
        <a class="list-item" href="{{ route('appointments.show', $a) }}" style="{{ in_array($a->status, ['cancelled','no_show']) ? 'opacity:.55' : '' }}">
          <div class="t"><b>{{ \App\Support\Fmt::time($a->localStart()) }}</b><small>{{ \App\Models\Service::durationLabel($a->durationMinutes()) }}</small></div>
          <span class="bar" style="background:{{ $a->staff?->color ?? '#7a1f56' }}" aria-hidden="true"></span>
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
    <div class="card-body"><x-bar-chart :money="false" :width="420" :height="250" :labels="$perDay['labels']" :series="[['name' => __('Bookings'), 'color' => '#7a1f56', 'values' => $perDay['values']]]" /></div>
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

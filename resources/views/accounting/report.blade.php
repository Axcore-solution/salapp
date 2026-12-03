@extends('layouts.app')
@section('title', __('Reports'))
@section('content')
@php
  $money = fn ($v) => \App\Support\Money::format($v);
  $net = $income - $expenses;
  $margin = $income > 0 ? $net / $income * 100 : 0;
  $maxExp = max(0.01, collect($expensesByCategory)->max('amount') ?? 0);
  $maxStaff = max(0.01, collect($byStaff)->max('amount') ?? 0);
  $maxSvc = max(0.01, collect($byService)->max('amount') ?? 0);
  $pctSuffix = \Axcore\CoreSaas\Support\Locales::base() === 'en' ? '%' : "\u{00A0}%";
  $dec = \Axcore\CoreSaas\Support\Currencies::ALL[\App\Support\Fmt::currency()][3];
@endphp
<div class="page-head" data-animate>
  <div><h1>{{ __('Profit and loss') }}</h1><p>{{ $period->label() }}</p></div>
  <div class="page-actions"><x-export-menu dataset="summary" :params="['period' => $period->key]" :label="__('Export report')" /></div>
</div>
<div style="margin-bottom:16px" data-animate>@include('accounting.partials.period-tabs')</div>

<div class="kpis kpis-4">
  <x-kpi :label="__('Income')" :value="$income" :money="true" icon="trending-up" tone="green" :i="1" :hint="$period->label()" />
  <x-kpi :label="__('Expenses')" :value="$expenses" :money="true" icon="trending-down" tone="red" :i="2" :hint="$period->label()" />
  <x-kpi :label="__('Net profit')" :value="$net" :money="true" icon="wallet" :tone="$net >= 0 ? 'teal' : 'amber'" :i="3" :hint="__('Income minus expenses')" />
  <x-kpi :label="__('Margin')" :value="$margin" :suffix="$pctSuffix" :decimals="1" icon="chart" tone="indigo" :i="4" :hint="__('Net profit as a share of income')" />
</div>

<section class="card" data-animate style="--i:5;margin-bottom:18px">
  <div class="card-head"><div><h3>{{ __('Deposits held versus earned') }}</h3><p>{{ __('Online deposits are held until the visit is completed.') }}</p></div></div>
  <div class="card-body"><div class="grid grid-3">
    <div class="qa" style="display:block"><span class="muted">{{ __('Held for upcoming appointments') }}</span><div style="font:600 24px var(--font-display);margin-top:4px">{{ $money($deposits['held']) }}</div></div>
    <div class="qa" style="display:block"><span class="muted">{{ __('Earned (visit completed)') }}</span><div style="font:600 24px var(--font-display);margin-top:4px;color:var(--green-700)">{{ $money($deposits['earned']) }}</div></div>
    <div class="qa" style="display:block"><span class="muted">{{ __('Kept (no-show or late cancellation)') }}</span><div style="font:600 24px var(--font-display);margin-top:4px;color:var(--amber-700)">{{ $money($deposits['kept']) }}</div></div>
  </div></div>
</section>

<section class="card" data-animate style="--i:6;margin-bottom:18px">
  <div class="card-head">
    <div><h3>{{ __('Month by month') }}</h3><p>{{ __('Income versus expenses') }}</p></div>
    <div class="legend"><span><i style="background:#7a1f56"></i>{{ __('Income') }}</span><span><i style="background:#b05e45"></i>{{ __('Expenses') }}</span></div>
  </div>
  <div class="card-body">
    <x-bar-chart :height="250" :labels="collect($monthly)->pluck('short')->all()" :series="[
      ['name' => __('Income'), 'color' => '#7a1f56', 'values' => collect($monthly)->pluck('income')->all()],
      ['name' => __('Expenses'), 'color' => '#b05e45', 'values' => collect($monthly)->pluck('expenses')->all()],
    ]" />
  </div>
</section>

<div class="grid grid-2" style="margin-bottom:18px">
  <section class="card" data-animate style="--i:7">
    <div class="card-head"><div><h3>{{ __('By staff') }}</h3><p>{{ __('Value of completed visits') }}</p></div></div>
    <div class="card-body">
      @forelse ($byStaff as $row)
        <div style="margin-bottom:16px"><div style="display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:6px"><span><b>{{ $row['label'] }}</b> <span class="muted">· {{ trans_choice('{1} 1 visit|[0,*] :count visits', $row['count'], ['count' => $row['count']]) }}</span></span><b>{{ $money($row['amount']) }}</b></div><div class="progress"><span style="width:{{ $row['amount'] / $maxStaff * 100 }}%"></span></div></div>
      @empty
        <x-empty-state icon="user-check" :title="__('No completed visits yet')" />
      @endforelse
    </div>
  </section>
  <section class="card" data-animate style="--i:8">
    <div class="card-head"><div><h3>{{ __('By service') }}</h3><p>{{ __('Value of completed visits') }}</p></div></div>
    <div class="card-body">
      @forelse ($byService as $row)
        <div style="margin-bottom:16px"><div style="display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:6px"><span><b>{{ $row['label'] }}</b> <span class="muted">· {{ trans_choice('{1} 1 time|[0,*] :count times', $row['count'], ['count' => $row['count']]) }}</span></span><b>{{ $money($row['amount']) }}</b></div><div class="progress"><span style="width:{{ $row['amount'] / $maxSvc * 100 }}%"></span></div></div>
      @empty
        <x-empty-state icon="scissors" :title="__('No completed visits yet')" />
      @endforelse
    </div>
  </section>
</div>

<section class="card" data-animate style="--i:9">
  <div class="card-head"><div><h3>{{ __('Expenses by category') }}</h3></div></div>
  <div class="card-body">
    @forelse ($expensesByCategory as $row)
      <div style="margin-bottom:16px"><div style="display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:6px"><span><b>{{ $row['label'] }}</b> <span class="muted">· {{ \App\Support\Fmt::number($expenses > 0 ? round($row['amount'] / $expenses * 100) : 0) }}%</span></span><b>{{ $money($row['amount']) }}</b></div><div class="progress"><span style="width:{{ $row['amount'] / $maxExp * 100 }}%;background:linear-gradient(90deg,#f2a516,#e5484d)"></span></div></div>
    @empty
      <x-empty-state icon="receipt" :title="__('No expenses in this period')" />
    @endforelse
  </div>
</section>
@endsection

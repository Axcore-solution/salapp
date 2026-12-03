@extends('layouts.app')
@section('title', $client->name)
@section('content')
@php $dec = \Axcore\CoreSaas\Support\Currencies::ALL[\App\Support\Fmt::currency()][3]; @endphp
<a href="{{ route('clients.index') }}" class="back-link"><x-icon name="arrow-left" :size="15" /> {{ __('Clients') }}</a>
<div class="page-head" data-animate>
  <div style="display:flex;gap:14px;align-items:center"><x-avatar :name="$client->name" size="lg" /><div><h1>{{ $client->name }}</h1><p>{{ $client->code() }} · {{ __('Client since :date', ['date' => \App\Support\Fmt::date($client->created_at)]) }}</p></div></div>
  <div class="page-actions">
    <a class="btn btn-secondary" href="{{ route('clients.edit', $client) }}"><x-icon name="edit" :size="16" /> {{ __('Edit') }}</a>
    <a class="btn btn-primary" href="{{ route('appointments.create', ['name' => $client->name, 'phone' => $client->phone, 'email' => $client->email]) }}"><x-icon name="plus" :size="16" /> {{ __('Book again') }}</a>
  </div>
</div>

<div class="kpis kpis-4">
  <x-kpi :label="__('Completed visits')" :value="$visits" icon="check-circle" tone="green" :i="1" :hint="__('Since :date', ['date' => \App\Support\Fmt::date($client->created_at)])" />
  <x-kpi :label="__('Total spent')" :value="$spent" :money="true" :decimals="$dec" icon="dollar" tone="indigo" :i="2" :hint="__('Paid across all visits')" />
  <x-kpi :label="__('No-shows')" :value="$noShows" icon="ban" tone="red" :i="3" :alert="$noShows > 1" :hint="$noShows > 1 ? __('Consider asking for a deposit') : __('Missed appointments')" />
  <x-kpi :label="__('Next visit')" :display="$next ? \App\Support\Fmt::dayMonth($next->localStart()) : '-'" icon="calendar" tone="teal" :i="4" :hint="$next ? \App\Support\Fmt::time($next->localStart()).' · '.$next->staff?->name : __('Nothing booked')" :href="$next ? route('appointments.show', $next) : null" />
</div>

<div class="grid grid-main">
  <section class="card" data-animate style="--i:5">
    <div class="card-head"><div><h3>{{ __('Visit history') }}</h3></div></div>
    @if ($appointments->count())
      <div class="table-wrap"><table class="table responsive">
        <thead><tr><th>{{ __('When') }}</th><th>{{ __('Services') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
          @foreach ($appointments as $a)
            <tr>
              <td data-label="{{ __('When') }}" class="nowrap"><b>{{ \App\Support\Fmt::date($a->localStart()) }}</b> <span class="muted">{{ \App\Support\Fmt::time($a->localStart()) }}</span></td>
              <td data-label="{{ __('Services') }}">{{ $a->serviceNames() }}</td>
              <td data-label="{{ __('Staff') }}">{{ $a->staff?->name }}</td>
              <td data-label="{{ __('Paid') }}" class="nowrap">{{ \App\Support\Money::format(max(0, $a->paidCents()) / 100) }}</td>
              <td data-label="{{ __('Status') }}"><x-appt-status :a="$a" /></td>
              <td><a class="btn btn-ghost btn-sm" href="{{ route('appointments.show', $a) }}">{{ __('Open') }}</a></td>
            </tr>
          @endforeach
        </tbody>
      </table></div>
    @else
      <x-empty-state icon="calendar" :title="__('No visits yet')" />
    @endif
  </section>
  <aside class="stack">
    <section class="card card-pad" data-animate style="--i:6">
      <h3>{{ __('Contact') }}</h3>
      <dl class="dl mt-4"><dt>{{ __('Phone') }}</dt><dd><a href="tel:{{ $client->phone }}">{{ $client->phone }}</a></dd><dt>{{ __('Email') }}</dt><dd>{{ $client->email ?: '-' }}</dd></dl>
    </section>
    <section class="card card-pad" data-animate style="--i:7">
      <h3>{{ __('Notes and preferences') }}</h3>
      @if ($client->allergies)<div class="callout warn mt-4"><x-icon name="alert" :size="18" /><div><b>{{ __('Allergies') }}</b><br>{{ $client->allergies }}</div></div>@endif
      <dl class="dl mt-4" style="grid-template-columns:1fr">
        <div><dt>{{ __('Preferences') }}</dt><dd style="text-align:left;white-space:pre-line">{{ $client->preferences ?: '-' }}</dd></div>
        <div><dt>{{ __('Notes') }}</dt><dd style="text-align:left;white-space:pre-line">{{ $client->notes ?: '-' }}</dd></div>
      </dl>
    </section>
  </aside>
</div>
@endsection

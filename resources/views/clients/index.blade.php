@extends('layouts.app')
@section('title', __('Clients'))
@section('content')
<div class="page-head" data-animate>
  <div><h1>{{ __('Clients') }}</h1><p>{{ __('One file per phone number, with every visit and what they spend.') }}</p></div>
  <div class="page-actions">
    <x-export-menu dataset="clients" :params="['q' => $q]" />
    <a href="{{ route('appointments.create') }}" class="btn btn-primary hide-phone"><x-icon name="plus" :size="17" /> {{ __('New booking') }}</a>
  </div>
</div>
<section class="card" data-animate style="--i:1">
  <div class="toolbar">
    <form method="GET" class="search-form" role="search" style="display:flex;gap:8px;flex:1;max-width:460px">
      <input class="input" type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search by name, phone or email') }}" aria-label="{{ __('Search') }}">
      <button class="btn btn-secondary" type="submit" aria-label="{{ __('Search') }}"><x-icon name="search" :size="16" /> <span class="hide-phone">{{ __('Search') }}</span></button>
    </form>
    <span class="muted">{{ trans_choice('{1} 1 client|[0,*] :count clients', $clients->total(), ['count' => $clients->total()]) }}</span>
  </div>
  @if ($clients->count())
    <div class="table-wrap"><table class="table responsive">
      <thead><tr><th>{{ __('Client') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Visits') }}</th><th>{{ __('Last or next visit') }}</th><th><span class="sr-only">{{ __('Actions') }}</span></th></tr></thead>
      <tbody>
        @foreach ($clients as $c)
          <tr>
            <td class="primary"><a class="cell-user" href="{{ route('clients.show', $c) }}"><x-avatar :name="$c->name" /><span style="min-width:0"><b>{{ $c->name }}</b><small>{{ $c->code() }}{{ $c->email ? ' · '.$c->email : '' }}</small></span></a></td>
            <td data-label="{{ __('Phone') }}">{{ $c->phone }}</td>
            <td data-label="{{ __('Visits') }}">{{ $c->visits_count }}</td>
            <td data-label="{{ __('Last or next visit') }}">{{ $c->last_visit ? \App\Support\Fmt::date(\App\Support\SalonTime::local($c->last_visit)) : '-' }}</td>
            <td><div class="row-actions"><a class="btn btn-secondary btn-sm" href="{{ route('clients.show', $c) }}">{{ __('Open') }} <x-icon name="chevron-right" :size="15" /></a></div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $clients->links('pagination.salapp') }}
  @else
    <x-empty-state icon="users" :title="__('No clients found')" :text="__('Clients are created automatically when someone books.')" />
  @endif
</section>
@endsection

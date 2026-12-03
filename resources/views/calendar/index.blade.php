@extends('layouts.app')
@section('title', __('Calendar'))
@push('head')<link rel="stylesheet" href="/assets/calendar.css?v={{ $assetVersion }}">@endpush
@section('content')
<div class="page-head page-head-slim" data-animate>
  <div><h1>{{ __('Calendar') }}</h1><p>{{ $cfg['staffOnly'] ? __('Your appointments. Tap or hover a booking for details.') : __('Everyone\'s appointments. Tap an empty time to book, tap a booking for details or to move it.') }}</p></div>
  <div class="page-actions">
    @unless ($cfg['staffOnly'])<x-export-menu dataset="appointments" :params="['period' => 'this_month']" />@endunless
    <a href="{{ route('appointments.create') }}" class="btn btn-primary hide-phone"><x-icon name="plus" :size="17" /> {{ __('New booking') }}</a>
  </div>
</div>

<section class="card" id="cal" data-animate style="--i:1" aria-label="{{ __('Calendar') }}">
  <div class="cal-bar">
    <div class="cal-nav">
      <button type="button" class="btn btn-secondary btn-sm cal-today" id="cal-today">{{ __('Today') }}</button>
      <button type="button" class="btn btn-secondary btn-sm btn-icon cal-prev" id="cal-prev" aria-label="{{ __('Previous') }}"><x-icon name="chevron-left" :size="16" /></button>
      <label class="date-jump cal-jump" title="{{ __('Jump to date') }}">
        <x-icon name="calendar" :size="16" class="faint cal-jump-ic" />
        <h2 id="cal-title" aria-live="polite"></h2>
        <x-icon name="chevron-down" :size="14" class="faint cal-jump-chev" />
        <input type="date" id="cal-date" value="{{ $cfg['date'] }}" aria-label="{{ __('Jump to date') }}">
      </label>
      <button type="button" class="btn btn-secondary btn-sm btn-icon cal-next" id="cal-next" aria-label="{{ __('Next') }}"><x-icon name="chevron-right" :size="16" /></button>
    </div>
    <div class="cal-tools">
      <div class="cal-zoom" role="group" aria-label="{{ __('Zoom') }}">
        <button type="button" class="btn btn-secondary btn-sm btn-icon" id="cal-zoom-out" aria-label="{{ __('Zoom out') }}" title="{{ __('Zoom out') }}"><x-icon name="zoom-out" :size="16" /></button>
        <button type="button" class="btn btn-secondary btn-sm btn-icon" id="cal-zoom-in" aria-label="{{ __('Zoom in') }}" title="{{ __('Zoom in') }}"><x-icon name="zoom-in" :size="16" /></button>
      </div>
      <div class="cal-views" role="group" aria-label="{{ __('View') }}">
        <button type="button" data-view="staff" title="{{ __('One column per staff member') }}">{{ __('By staff') }}</button>
        <button type="button" data-view="day">{{ __('Day') }}</button>
        <button type="button" data-view="week">{{ __('Week') }}</button>
        <button type="button" data-view="month">{{ __('Month') }}</button>
      </div>
      <button type="button" class="btn btn-secondary btn-sm btn-icon cal-filter-btn" id="cal-filter-btn" aria-controls="cal-filters" aria-expanded="false" aria-label="{{ __('Filters') }}" title="{{ __('Filters') }}"><x-icon name="filter" :size="17" /><span class="cal-filter-dot" hidden></span></button>
    </div>
  </div>
  <div class="cal-sheet-bg" data-filters-close hidden></div>
  <div class="cal-filters" id="cal-filters" role="group" aria-label="{{ __('Filters') }}">
    <div class="cal-sheet-h"><h3>{{ __('Filters') }}</h3><button type="button" class="btn btn-primary btn-sm" data-filters-close>{{ __('Done') }}</button></div>
    <x-icon name="filter" :size="16" class="faint cal-f-ic" />
    @unless ($cfg['staffOnly'])
      <label class="cal-f"><span class="label">{{ __('Staff') }}</span><select class="select" id="cal-f-staff" aria-label="{{ __('Staff') }}"><option value="">{{ __('All staff') }}</option>@foreach ($staffList as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
    @endunless
    <label class="cal-f"><span class="label">{{ __('Status') }}</span><select class="select" id="cal-f-status" aria-label="{{ __('Status') }}"><option value="">{{ __('All statuses') }}</option>@foreach ($statuses as $k => $label)@if ($k !== 'expired')<option value="{{ $k }}">{{ $label }}</option>@endif @endforeach</select></label>
    <label class="cal-f"><span class="label">{{ __('Colour by') }}</span><select class="select" id="cal-f-color" aria-label="{{ __('Colour by') }}"><option value="staff">{{ __('Colour by staff') }}</option><option value="status">{{ __('Colour by status') }}</option></select></label>
    <div class="cal-legend" id="cal-legend"></div>
  </div>
  <div id="cal-stage"></div>
</section>
@endsection
@push('scripts')
@php $calCfg = $cfg + ['statuses' => $statuses, 'tz' => \App\Support\SalonTime::tzName()]; @endphp
<script>window.CAL = {!! json_encode($calCfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};</script>
<script src="/assets/calendar.js?v={{ $assetVersion }}" defer></script>
@endpush

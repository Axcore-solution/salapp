@extends('layouts.app')
@section('title', __('Calendar'))
@push('head')<link rel="stylesheet" href="/assets/calendar.css?v={{ $assetVersion }}">@endpush
@section('content')
<div class="page-head" data-animate>
  <div><h1>{{ __('Calendar') }}</h1><p>{{ $cfg['staffOnly'] ? __('Your appointments. Tap or hover a booking for details.') : __('Everyone\'s appointments. Tap an empty time to book, tap a booking for details or to move it.') }}</p></div>
  <div class="page-actions">
    @unless ($cfg['staffOnly'])<x-export-menu dataset="appointments" :params="['period' => 'this_month']" />@endunless
    <a href="{{ route('appointments.create') }}" class="btn btn-primary"><x-icon name="plus" :size="17" /> {{ __('New booking') }}</a>
  </div>
</div>

<section class="card" id="cal" data-animate style="--i:1" aria-label="{{ __('Calendar') }}">
  <div class="cal-bar">
    <div class="cal-nav">
      <button type="button" class="btn btn-secondary btn-sm" id="cal-today">{{ __('Today') }}</button>
      <button type="button" class="btn btn-secondary btn-sm btn-icon" id="cal-prev" aria-label="{{ __('Previous') }}"><x-icon name="chevron-left" :size="16" /></button>
      <button type="button" class="btn btn-secondary btn-sm btn-icon" id="cal-next" aria-label="{{ __('Next') }}"><x-icon name="chevron-right" :size="16" /></button>
      <span class="date-jump btn btn-ghost btn-sm btn-icon" title="{{ __('Jump to date') }}"><x-icon name="calendar" :size="16" /><input type="date" id="cal-date" value="{{ $cfg['date'] }}" aria-label="{{ __('Jump to date') }}"></span>
      <h2 id="cal-title" aria-live="polite"></h2>
    </div>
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
  </div>
  <div class="cal-filters">
    <x-icon name="filter" :size="16" class="faint" />
    @unless ($cfg['staffOnly'])
      <select class="select" id="cal-f-staff" aria-label="{{ __('Staff') }}"><option value="">{{ __('All staff') }}</option>@foreach ($staffList as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
    @endunless
    <select class="select" id="cal-f-status" aria-label="{{ __('Status') }}"><option value="">{{ __('All statuses') }}</option>@foreach ($statuses as $k => $label)@if ($k !== 'expired')<option value="{{ $k }}">{{ $label }}</option>@endif @endforeach</select>
    <select class="select" id="cal-f-color" aria-label="{{ __('Colour by') }}"><option value="staff">{{ __('Colour by staff') }}</option><option value="status">{{ __('Colour by status') }}</option></select>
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

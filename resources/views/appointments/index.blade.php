@extends('layouts.app')
@section('title', __('Appointments'))
@section('content')
@php
  $f = fn (array $over = []) => route('appointments.index', array_filter(array_merge(['range' => $range, 'status' => $status, 'staff' => $staffId, 'q' => $q], $over), fn ($v) => $v !== null && $v !== '' && $v !== 0));
  $ranges = ['upcoming' => __('Upcoming'), 'today' => __('Today'), 'past' => __('Past'), 'all' => __('All')];
  $front = auth()->user()->hasAnyRole(['owner', 'reception']);
@endphp
<div class="page-head" data-animate>
  <div><h1>{{ __('Appointments') }}</h1><p>{{ __('Every booking, with its payment status.') }}</p></div>
  <div class="page-actions">
    @if ($front)<x-export-menu dataset="appointments" :params="['period' => 'this_month']" />@endif
    <a href="{{ route('appointments.create') }}" class="btn btn-primary"><x-icon name="plus" :size="17" /> {{ __('New booking') }}</a>
  </div>
</div>

<section class="card" data-animate style="--i:1">
  <div class="toolbar">
    <div class="tabs" role="tablist" aria-label="{{ __('Range') }}">
      @foreach ($ranges as $k => $label)
        <a href="{{ $f(['range' => $k]) }}" class="{{ $range === $k ? 'active' : '' }}" @if ($range === $k) aria-current="true" @endif>{{ $label }}</a>
      @endforeach
    </div>
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <input type="hidden" name="range" value="{{ $range }}">
      <input class="input" style="height:36px;width:200px" type="search" name="q" value="{{ $q }}" placeholder="{{ __('Name, phone or email') }}" aria-label="{{ __('Search') }}">
      <select class="select" name="status" style="height:36px;min-width:150px" data-autosubmit aria-label="{{ __('Status') }}">
        <option value="">{{ __('All statuses') }}</option>
        @foreach (\App\Models\Appointment::statusLabels() as $k => $label)<option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>@endforeach
      </select>
      @if ($staffList->count())
        <select class="select" name="staff" style="height:36px;min-width:150px" data-autosubmit aria-label="{{ __('Staff') }}">
          <option value="">{{ __('All staff') }}</option>
          @foreach ($staffList as $s)<option value="{{ $s->id }}" @selected($staffId === $s->id)>{{ $s->name }}</option>@endforeach
        </select>
      @endif
      <button class="btn btn-secondary btn-sm" type="submit"><x-icon name="search" :size="15" /> {{ __('Search') }}</button>
    </form>
  </div>

  @if ($appointments->count())
    <div class="table-wrap">
      <table class="table responsive">
        <thead><tr><th>{{ __('When') }}</th><th>{{ __('Client') }}</th><th>{{ __('Services') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Total') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Status') }}</th><th><span class="sr-only">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
          @foreach ($appointments as $a)
            @php $paid = max(0, $a->paidCents()); $s = $a->localStart(); @endphp
            <tr>
              <td data-label="{{ __('When') }}" class="nowrap"><div class="faint" style="font-size:12px">{{ $s->isToday() ? __('Today') : ($s->isTomorrow() ? __('Tomorrow') : \App\Support\Fmt::weekday($s).', '.\App\Support\Fmt::dayMonth($s)) }}</div><b>{{ \App\Support\Fmt::time($s) }}</b></td>
              <td class="primary"><div class="cell-user"><x-avatar :name="$a->name" /><span style="min-width:0"><b>{{ $a->name }}</b><small>{{ $a->phone }}</small></span></div></td>
              <td data-label="{{ __('Services') }}">{{ $a->serviceNames() }}</td>
              <td data-label="{{ __('Staff') }}"><span style="display:inline-flex;align-items:center;gap:7px"><i style="width:9px;height:9px;border-radius:50%;background:{{ $a->staff?->color }}"></i>{{ $a->staff?->name }}</span></td>
              <td data-label="{{ __('Total') }}" class="nowrap">{{ \App\Support\Money::format($a->total_cents / 100) }}</td>
              <td data-label="{{ __('Paid') }}" class="nowrap">{{ $paid ? \App\Support\Money::format($paid / 100) : '-' }}@if ($a->payment_mode === 'online')<span class="badge plain badge-info" style="margin-left:6px">{{ $a->isFullOnline() ? __('Online (paid in full)') : __('Online') }}</span>@endif</td>
              <td data-label="{{ __('Status') }}"><x-appt-status :a="$a" /></td>
              <td><div class="row-actions"><a class="btn btn-secondary btn-sm" href="{{ route('appointments.show', $a) }}">{{ __('Open') }} <x-icon name="chevron-right" :size="15" /></a></div></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $appointments->links('pagination.salapp') }}
  @else
    <x-empty-state icon="calendar" :title="__('No appointments found')" :text="__('Try another filter, or create a booking.')"><a href="{{ route('appointments.create') }}" class="btn btn-primary"><x-icon name="plus" :size="17" /> {{ __('New booking') }}</a></x-empty-state>
  @endif
</section>
@endsection

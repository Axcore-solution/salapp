@extends('layouts.app')
@section('title', __('Staff'))
@section('content')
<div class="page-head" data-animate>
  <div><h1>{{ __('Staff') }}</h1><p>{{ __('Your team: hours, days off, the services they perform and an optional login.') }}</p></div>
  <div class="page-actions"><x-export-menu dataset="staff" /><a href="{{ route('staff.create') }}" class="btn btn-primary"><x-icon name="plus" :size="17" /> {{ __('Add staff member') }}</a></div>
</div>
@if ($staffList->isEmpty())
  <div class="card"><x-empty-state icon="user-check" :title="__('No staff yet')" :text="__('Add the people who take appointments. Each gets a column in the calendar.')"><a class="btn btn-primary" href="{{ route('staff.create') }}">{{ __('Add staff member') }}</a></x-empty-state></div>
@else
<div class="grid grid-2">
  @foreach ($staffList as $i => $s)
    <article class="card card-pad lift" data-animate style="--i:{{ $i + 1 }};{{ $s->active ? '' : 'opacity:.7' }}">
      <div style="display:flex;gap:16px;align-items:flex-start">
        @if ($s->photoUrl())<img src="{{ $s->photoUrl() }}" alt="" style="width:72px;height:72px;border-radius:20px;object-fit:cover;border:3px solid {{ $s->color }}">@else<x-avatar :name="$s->name" size="lg" style="width:72px;height:72px;border-radius:20px" />@endif
        <div style="min-width:0;flex:1"><h3>{{ $s->name }}</h3><p class="muted" style="font-size:13px">{{ $s->title ?: __('No title') }}</p>
          <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">
            <span class="badge plain {{ $s->active ? 'badge-success' : 'badge-neutral' }}">{{ $s->active ? __('Bookable') : __('Hidden') }}</span>
            <span class="badge plain badge-neutral">{{ trans_choice('{1} 1 service|[0,*] :count services', $s->services->count(), ['count' => $s->services->count()]) }}</span>
            @if ($s->user)<span class="badge plain badge-info">{{ __('Has login') }}</span>@endif
            @if ($s->timeOff->where('ends_on', '>=', today())->count())<span class="badge plain badge-warning">{{ __('Days off planned') }}</span>@endif
          </div></div>
        <span style="width:14px;height:14px;border-radius:50%;background:{{ $s->color }};flex:none" aria-hidden="true"></span>
      </div>
      <div class="field mt-4"><span class="label">{{ __('Calendar feed') }} <span class="opt">({{ __('subscribe in Google Calendar or Outlook') }})</span></span>
        <input class="input" style="height:38px" readonly value="{{ route('calendar.feed', $s->calendar_token) }}" onclick="this.select()" aria-label="{{ __('Calendar feed') }}"></div>
      <div class="row-actions mt-4" style="justify-content:flex-start">
        <a class="btn btn-secondary btn-sm" href="{{ route('staff.edit', $s) }}"><x-icon name="edit" :size="15" /> {{ __('Edit') }}</a>
        <form method="POST" action="{{ route('staff.destroy', $s) }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" type="submit">{{ $s->active ? __('Hide from booking') : __('Show again') }}</button></form>
      </div>
    </article>
  @endforeach
</div>
@endif
@endsection

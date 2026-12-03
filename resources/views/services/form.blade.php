@extends('layouts.app')
@section('title', $service->exists ? __('Edit service') : __('Add service'))
@section('content')
@php
  $dec = \Axcore\CoreSaas\Support\Currencies::ALL[\App\Support\Fmt::currency()][3];
  $step = $dec === 0 ? '1' : '0.01';
  $sym = \App\Support\Fmt::symbol();
  $sel = old('staff', $selected);
  $over = $service->exists ? $service->staff()->get()->mapWithKeys(fn ($s) => [$s->id => $s->pivot->price_cents]) : collect();
@endphp
<a href="{{ route('services.index') }}" class="back-link"><x-icon name="arrow-left" :size="15" /> {{ __('Services') }}</a>
<div class="page-head" data-animate><div><h1>{{ $service->exists ? __('Edit :name', ['name' => $service->name]) : __('Add a service') }}</h1><p>{{ __('Clients see the name, description, duration and price on your booking page.') }}</p></div></div>
<form method="POST" action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}" class="card form-card" style="max-width:860px" data-animate novalidate>
  @csrf @if ($service->exists) @method('PUT') @endif
  <div class="form-section">
    <h3>{{ __('Service') }}</h3>
    <div class="fields">
      <div class="field full @error('name') has-error @enderror"><label class="label" for="name">{{ __('Name') }}</label><input class="input" id="name" name="name" value="{{ old('name', $service->name) }}" required maxlength="120" placeholder="{{ __('For example: Men\'s haircut') }}">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label class="label" for="category_id">{{ __('Category') }}</label>
        <select class="select" id="category_id" name="category_id"><option value="">{{ __('No category') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id', $service->category_id) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
      <div class="field @error('duration_minutes') has-error @enderror"><label class="label" for="duration">{{ __('Duration (minutes)') }}</label><input class="input" id="duration" type="number" name="duration_minutes" min="5" max="720" step="5" value="{{ old('duration_minutes', $service->duration_minutes ?: 30) }}" required>@error('duration_minutes')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field @error('price') has-error @enderror"><label class="label" for="price">{{ __('Price') }}</label><div class="input-group"><span class="lead">{{ $sym }}</span><input class="input" id="price" type="number" step="{{ $step }}" min="0" name="price" value="{{ old('price', $service->exists ? \App\Support\Fmt::raw($service->price()) : '') }}" required></div>@error('price')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label class="label" for="sort">{{ __('Order in the menu') }}</label><input class="input" id="sort" type="number" name="sort" min="0" max="9999" value="{{ old('sort', $service->sort ?? 0) }}"></div>
      <div class="field full"><label class="label" for="description">{{ __('Description') }} <span class="opt">{{ __('(optional)') }}</span></label><textarea class="textarea" id="description" name="description" rows="3" maxlength="1000">{{ old('description', $service->description) }}</textarea></div>
      <div class="field full"><label class="check"><input type="checkbox" name="active" value="1" {{ old('active', $service->exists ? $service->active : true) ? 'checked' : '' }}> {{ __('Bookable online') }}</label></div>
    </div>
  </div>
  <div class="form-section">
    <h3>{{ __('Who performs it') }}</h3>
    <p>{{ __('Only the people ticked here can be booked for this service. A price in the second box overrides the menu price for that person.') }}</p>
    @forelse ($staffList as $st)
      <div style="display:grid;grid-template-columns:1fr minmax(120px,160px);gap:10px;align-items:center;margin-bottom:8px">
        <label class="check"><input type="checkbox" name="staff[]" value="{{ $st->id }}" @checked(in_array($st->id, array_map('intval', (array) $sel)))> <span style="display:inline-flex;align-items:center;gap:7px"><i style="width:10px;height:10px;border-radius:50%;background:{{ $st->color }}"></i>{{ $st->name }}@if (! $st->active) <small class="muted">({{ __('hidden') }})</small>@endif</span></label>
        <div class="input-group"><span class="lead">{{ $sym }}</span><input class="input" style="height:38px" type="number" step="{{ $step }}" min="0" name="override[{{ $st->id }}]" value="{{ old('override.'.$st->id, isset($over[$st->id]) && $over[$st->id] !== null ? \App\Support\Fmt::raw($over[$st->id] / 100) : '') }}" placeholder="{{ __('menu price') }}" aria-label="{{ __('Own price for :name', ['name' => $st->name]) }}"></div>
      </div>
    @empty
      <div class="callout warn"><x-icon name="alert" :size="18" /><div>{{ __('Add a staff member first, then come back to choose who performs this service.') }} <a class="card-link" href="{{ route('staff.create') }}">{{ __('Add staff') }}</a></div></div>
    @endforelse
  </div>
  <div class="form-actions sticky"><a href="{{ route('services.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a><button class="btn btn-primary" type="submit"><x-icon name="check" :size="17" /> {{ __('Save service') }}</button></div>
</form>
@endsection

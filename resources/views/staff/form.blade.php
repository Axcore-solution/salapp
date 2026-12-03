@extends('layouts.app')
@section('title', $staff->exists ? __('Edit staff member') : __('Add staff member'))
@section('content')
@php
  $hours = old('hours', $staff->working_hours ?? []);
  $dayLabels = \App\Models\Staff::dayLabels();
  $dec = \Axcore\CoreSaas\Support\Currencies::ALL[\App\Support\Fmt::currency()][3];
  $step = $dec === 0 ? '1' : '0.01';
  $sym = \App\Support\Fmt::symbol();
  $selServices = array_map('intval', (array) old('services', $staff->exists ? $staff->services->pluck('id')->all() : []));
@endphp
<a href="{{ route('staff.index') }}" class="back-link"><x-icon name="arrow-left" :size="15" /> {{ __('Staff') }}</a>
<div class="page-head" data-animate><div><h1>{{ $staff->exists ? __('Edit :name', ['name' => $staff->name]) : __('Add a staff member') }}</h1><p>{{ __('Hours are in your salon timezone.') }}</p></div></div>
<form method="POST" action="{{ $staff->exists ? route('staff.update', $staff) : route('staff.store') }}" enctype="multipart/form-data" class="card form-card" style="max-width:860px" data-animate novalidate>
  @csrf @if ($staff->exists) @method('PUT') @endif
  <div class="form-section">
    <h3>{{ __('Profile') }}</h3>
    <label class="dropzone" data-dropzone style="margin-bottom:16px"><span class="preview" style="border-radius:50%">@if ($staff->photoUrl())<img src="{{ $staff->photoUrl() }}" alt="">@else<img hidden alt=""><span class="ph" style="color:var(--ink-300)"><x-icon name="user-check" :size="30" :stroke="1.6" /></span>@endif</span>
      <span style="display:flex;flex-direction:column;gap:4px"><b style="font-size:14px">{{ __('Drop a photo or') }} <span style="color:var(--indigo-600)">{{ __('browse') }}</span></b><span class="help" data-file-name>{{ __('PNG, JPG or WebP, shown on your booking page.') }}</span><input type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="sr-only"></span></label>
    @error('photo')<span class="error">{{ $message }}</span>@enderror
    @if ($staff->photoUrl())<label class="check"><input type="checkbox" name="remove_photo" value="1"> {{ __('Remove photo') }}</label>@endif
    <div class="fields mt-3">
      <div class="field full @error('name') has-error @enderror"><label class="label" for="name">{{ __('Name') }}</label><input class="input" id="name" name="name" value="{{ old('name', $staff->name) }}" required maxlength="120">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label class="label" for="title">{{ __('Title') }} <span class="opt">{{ __('(optional)') }}</span></label><input class="input" id="title" name="title" value="{{ old('title', $staff->title) }}" maxlength="120" placeholder="{{ __('Senior stylist') }}"></div>
      <div class="field"><label class="label" for="sort">{{ __('Order') }}</label><input class="input" id="sort" type="number" min="0" max="9999" name="sort" value="{{ old('sort', $staff->sort ?? 0) }}"></div>
      <div class="field full"><label class="label" for="bio">{{ __('About') }} <span class="opt">{{ __('(optional)') }}</span></label><textarea class="textarea" id="bio" name="bio" rows="3" maxlength="2000">{{ old('bio', $staff->bio) }}</textarea></div>
      <div class="field full"><span class="label">{{ __('Calendar colour') }}</span>
        <div class="swatches" data-color-sync>
          @foreach ($swatches as $hex)<label class="swatch" style="background:{{ $hex }}" title="{{ $hex }}"><input type="radio" name="_swatch" value="{{ $hex }}" @checked(strtolower(old('color', $staff->color)) === $hex)><span class="sr-only">{{ $hex }}</span></label>@endforeach
          <label class="swatch-custom" style="--pick:{{ old('color', $staff->color) }}"><span class="chip" aria-hidden="true"></span><span>{{ __('Custom') }}</span><span class="hex" data-hex>{{ old('color', $staff->color) }}</span><input type="color" value="{{ old('color', $staff->color) }}" aria-label="{{ __('Custom colour') }}"></label><input type="hidden" name="color" value="{{ old('color', $staff->color) }}">
        </div></div>
      <div class="field full"><label class="check"><input type="checkbox" name="active" value="1" {{ old('active', $staff->exists ? $staff->active : true) ? 'checked' : '' }}> {{ __('Bookable (shown on the booking page and in the calendar)') }}</label></div>
    </div>
  </div>

  <div class="form-section">
    <h3>{{ __('Working hours') }}</h3><p>{{ __('Up to two ranges per day, for example a lunch break. Leave a day empty for a day off.') }}</p>
    @foreach ($dayLabels as $k => $label)
      @php $w = $hours[$k] ?? []; @endphp
      <div class="hrs-row" style="display:grid;grid-template-columns:110px 1fr 1fr;gap:10px;align-items:center;margin-bottom:10px">
        <b style="font-size:14px">{{ $label }}</b>
        @foreach ([0, 1] as $r)
          <div class="hrs-cell" style="display:flex;gap:6px;align-items:center"><input class="input" style="height:40px" type="time" name="hours[{{ $k }}][{{ $r }}][0]" value="{{ $w[$r][0] ?? '' }}" aria-label="{{ __('From, :day', ['day' => $label]) }}"><span class="muted">{{ __('to') }}</span><input class="input" style="height:40px" type="time" name="hours[{{ $k }}][{{ $r }}][1]" value="{{ $w[$r][1] ?? '' }}" aria-label="{{ __('Until, :day', ['day' => $label]) }}"></div>
        @endforeach
      </div>
    @endforeach
  </div>

  <div class="form-section">
    <h3>{{ __('Services this person performs') }}</h3><p>{{ __('Optional: type a price to charge something different from the menu price.') }}</p>
    @forelse ($services as $svc)
      <div style="display:grid;grid-template-columns:1fr minmax(110px,150px);gap:10px;align-items:center;margin-bottom:8px">
        <label class="check"><input type="checkbox" name="services[]" value="{{ $svc->id }}" @checked(in_array($svc->id, $selServices))> <span>{{ $svc->category?->name ? $svc->category->name.' · ' : '' }}<b>{{ $svc->name }}</b> <small class="muted">{{ \App\Models\Service::durationLabel($svc->duration_minutes) }} · {{ \App\Support\Money::format($svc->price()) }}</small></span></label>
        <div class="input-group"><span class="lead">{{ $sym }}</span><input class="input" style="height:38px" type="number" step="{{ $step }}" min="0" name="override[{{ $svc->id }}]" value="{{ old('override.'.$svc->id, isset($overrides[$svc->id]) && $overrides[$svc->id] !== null ? \App\Support\Fmt::raw($overrides[$svc->id] / 100) : '') }}" placeholder="{{ __('menu price') }}" aria-label="{{ __('Own price for :name', ['name' => $svc->name]) }}"></div>
      </div>
    @empty
      <div class="callout warn"><x-icon name="alert" :size="18" /><div>{{ __('Your menu is empty.') }} <a class="card-link" href="{{ route('services.create') }}">{{ __('Add a service') }}</a></div></div>
    @endforelse
  </div>

  <div class="form-section">
    <h3>{{ __('Login (optional)') }}</h3><p>{{ __('Gives this person access to their own calendar and appointments only.') }}</p>
    <div class="fields">
      <div class="field @error('login_email') has-error @enderror"><label class="label" for="login_email">{{ __('Login email') }}</label><input class="input" id="login_email" type="email" name="login_email" value="{{ old('login_email', $staff->user?->email) }}" autocomplete="off">@error('login_email')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field @error('login_password') has-error @enderror"><label class="label" for="login_password">{{ $staff->user ? __('New password') : __('Password') }} @if ($staff->user)<span class="opt">{{ __('(leave empty to keep)') }}</span>@endif</label><input class="input" id="login_password" type="text" name="login_password" minlength="8" autocomplete="off" placeholder="{{ __('At least 8 characters') }}">@error('login_password')<span class="error">{{ $message }}</span>@enderror</div>
      @if ($staff->user)<div class="field full"><label class="check"><input type="checkbox" name="remove_login" value="1"> {{ __('Remove this login') }}</label></div>@endif
    </div>
  </div>
  <div class="form-actions sticky"><a href="{{ route('staff.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a><button class="btn btn-primary" type="submit"><x-icon name="check" :size="17" /> {{ __('Save staff member') }}</button></div>
</form>

@if ($staff->exists)
<section class="card card-pad" id="time-off" style="max-width:860px;margin-top:18px" data-animate>
  <h3>{{ __('Days off and holidays') }}</h3><p class="muted">{{ __('No online bookings are possible on these dates.') }}</p>
  @if ($staff->timeOff->count())
    <div class="table-wrap mt-4"><table class="table"><thead><tr><th>{{ __('From') }}</th><th>{{ __('To') }}</th><th>{{ __('Note') }}</th><th></th></tr></thead><tbody>
      @foreach ($staff->timeOff as $t)
        <tr><td>{{ \App\Support\Fmt::date($t->starts_on) }}</td><td>{{ \App\Support\Fmt::date($t->ends_on) }}</td><td>{{ $t->note }}</td>
          <td><form method="POST" action="{{ route('staff.timeoff.destroy', $t->id) }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="{{ __('Remove') }}"><x-icon name="trash" :size="16" /></button></form></td></tr>
      @endforeach
    </tbody></table></div>
  @endif
  <form method="POST" action="{{ route('staff.timeoff.store', $staff) }}" class="fields mt-4" novalidate>
    @csrf
    <div class="field"><label class="label" for="to-from">{{ __('From') }}</label><input class="input" id="to-from" type="date" name="starts_on" required></div>
    <div class="field"><label class="label" for="to-to">{{ __('To (inclusive)') }}</label><input class="input" id="to-to" type="date" name="ends_on" required></div>
    <div class="field full"><label class="label" for="to-note">{{ __('Note') }} <span class="opt">{{ __('(optional)') }}</span></label><input class="input" id="to-note" name="note" maxlength="160" placeholder="{{ __('Holiday, training...') }}"></div>
    <div class="field full"><button class="btn btn-secondary" type="submit"><x-icon name="plus" :size="16" /> {{ __('Add days off') }}</button></div>
  </form>
</section>
@endif
@endsection

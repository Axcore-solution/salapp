@extends('layouts.app')
@section('title', __('Edit client'))
@section('content')
<a href="{{ route('clients.show', $client) }}" class="back-link"><x-icon name="arrow-left" :size="15" /> {{ $client->name }}</a>
<div class="page-head" data-animate><div><h1>{{ __('Edit client') }}</h1><p>{{ __('The phone number identifies the client and cannot be changed here.') }}</p></div></div>
<form method="POST" action="{{ route('clients.update', $client) }}" class="card form-card" style="max-width:760px" data-animate novalidate>
  @csrf @method('PUT')
  <div class="form-section">
    <div class="fields">
      <div class="field @error('name') has-error @enderror"><label class="label" for="name">{{ __('Name') }}</label><input class="input" id="name" name="name" value="{{ old('name', $client->name) }}" required>@error('name')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field"><label class="label" for="phone">{{ __('Phone') }}</label><input class="input" id="phone" value="{{ $client->phone }}" disabled></div>
      <div class="field full @error('email') has-error @enderror"><label class="label" for="email">{{ __('Email') }}</label><input class="input" id="email" type="email" name="email" value="{{ old('email', $client->email) }}">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field full"><label class="label" for="allergies">{{ __('Allergies') }}</label><textarea class="textarea" id="allergies" name="allergies" rows="2" placeholder="{{ __('For example: hair dye, nail products, latex') }}">{{ old('allergies', $client->allergies) }}</textarea></div>
      <div class="field full"><label class="label" for="preferences">{{ __('Preferences') }}</label><textarea class="textarea" id="preferences" name="preferences" rows="2" placeholder="{{ __('Favourite stylist, products, how they like their coffee...') }}">{{ old('preferences', $client->preferences) }}</textarea></div>
      <div class="field full"><label class="label" for="notes">{{ __('Notes') }}</label><textarea class="textarea" id="notes" name="notes" rows="3">{{ old('notes', $client->notes) }}</textarea></div>
    </div>
  </div>
  <div class="form-actions sticky"><a href="{{ route('clients.show', $client) }}" class="btn btn-secondary">{{ __('Cancel') }}</a><button class="btn btn-primary" type="submit"><x-icon name="check" :size="17" /> {{ __('Save client') }}</button></div>
</form>
@endsection

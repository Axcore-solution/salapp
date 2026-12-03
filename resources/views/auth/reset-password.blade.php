@extends('layouts.guest')
@section('title', __('Choose a new password'))
@section('content')
<div class="auth-card {{ $errors->any() ? 'shake' : '' }}" data-animate>
  <img class="mark" src="/assets/brand/icon-192.png" alt="Salapp" width="52" height="52">
  <h1>{{ __('Choose a new password') }}</h1>
  <p class="sub">{{ __('Use at least 8 characters.') }}</p>

  @if ($errors->any())
    <div class="callout danger" role="alert" style="margin-bottom:18px">{!! \App\Support\Icons::svg('alert', 18) !!}<div>{{ $errors->first() }}</div></div>
  @endif

  <form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="field">
      <label class="label" for="email">{{ __('Email') }}</label>
      <input class="input" id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required>
    </div>
    <div class="field">
      <label class="label" for="password">{{ __('New password') }}</label>
      <div class="input-group">
        <span class="lead">{!! \App\Support\Icons::svg('lock', 17) !!}</span>
        <input class="input" id="password" type="password" name="password" autocomplete="new-password" required minlength="8" style="padding-right:46px">
        <span class="trail"><button type="button" class="pw-toggle" data-toggle-password="#password" aria-label="{{ __('Show password') }}">{!! \App\Support\Icons::svg('eye', 18) !!}</button></span>
      </div>
    </div>
    <div class="field">
      <label class="label" for="password_confirmation">{{ __('Confirm new password') }}</label>
      <input class="input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8">
    </div>
    <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:22px">{{ __('Reset password') }}</button>
  </form>
</div>
@endsection

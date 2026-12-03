@extends('layouts.guest')
@section('title', __('Forgot password'))
@section('content')
<div class="auth-card {{ $errors->any() ? 'shake' : '' }}" data-animate>
  <img class="mark" src="/assets/brand/icon-192.png" alt="Salapp" width="52" height="52">
  <h1>{{ __('Forgot your password?') }}</h1>
  <p class="sub">{{ __('Enter your email and we will send you a link to choose a new one.') }}</p>

  @if (session('sent'))
    <div class="callout info" role="status" style="margin-bottom:18px">
      {!! \App\Support\Icons::svg('mail', 18) !!}
      <div><b>{{ __('Check your inbox.') }}</b> {{ __('If that email has an account, a reset link is on its way.') }}</div>
    </div>
  @endif
  @error('email')
    <div class="callout danger" role="alert" style="margin-bottom:18px">{!! \App\Support\Icons::svg('alert', 18) !!}<div>{{ $message }}</div></div>
  @enderror

  <form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="field">
      <label class="label" for="email">{{ __('Email') }}</label>
      <div class="input-group">
        <span class="lead">{!! \App\Support\Icons::svg('mail', 17) !!}</span>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="{{ __('you@yoursalon.com') }}">
      </div>
    </div>
    <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:22px">{{ __('Send reset link') }}</button>
  </form>
  <p class="alt"><a href="{{ route('login') }}">{{ __('Back to log in') }}</a></p>
</div>
@endsection

@extends('layouts.guest')
@section('title', __('Log in'))
@section('content')
<div class="auth-card {{ $errors->any() ? 'shake' : '' }}" data-animate>
  <img class="mark" src="/assets/brand/icon-192.png" alt="Salapp" width="52" height="52">
  <h1>{{ __('Welcome back') }}</h1>
  <p class="sub">{{ __('Log in to manage your salon.') }}</p>

  @if (session('status'))
    <div class="callout info" role="status" style="margin-bottom:18px">{!! \App\Support\Icons::svg('info', 18) !!}<div>{{ session('status') }}</div></div>
  @endif
  @if ($errors->any())
    <div class="callout danger" role="alert" style="margin-bottom:18px">
      {!! \App\Support\Icons::svg('alert', 18) !!}
      <div>{{ $errors->first() }}</div>
    </div>
  @endif

  <form method="POST" action="{{ route('login') }}" novalidate>
    @csrf
    <div class="field">
      <label class="label" for="email">{{ __('Email') }}</label>
      <div class="input-group">
        <span class="lead">{!! \App\Support\Icons::svg('mail', 17) !!}</span>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus placeholder="{{ __('you@yoursalon.com') }}">
      </div>
    </div>
    <div class="field">
      <label class="label" for="password">{{ __('Password') }}</label>
      <div class="input-group">
        <span class="lead">{!! \App\Support\Icons::svg('lock', 17) !!}</span>
        <input class="input" id="password" type="password" name="password" autocomplete="current-password" required placeholder="{{ __('Your password') }}" style="padding-right:46px">
        <span class="trail"><button type="button" class="pw-toggle" data-toggle-password="#password" aria-label="{{ __('Show password') }}" aria-pressed="false">{!! \App\Support\Icons::svg('eye', 18) !!}</button></span>
      </div>
    </div>
    <div class="row">
      <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('Keep me logged in') }}</label>
      <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
    </div>
    <button type="submit" class="btn btn-primary btn-lg btn-block">{{ __('Log in') }} {!! \App\Support\Icons::svg('arrow-right', 18) !!}</button>
  </form>

  <p class="alt">{{ __('New here?') }} <a href="{{ route('signup') }}">{{ __('Start your free trial') }}</a></p>
</div>
@endsection

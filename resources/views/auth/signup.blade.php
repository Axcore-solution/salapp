@extends('layouts.guest')
@section('title', __('Start your free trial'))
@section('content')
@php
  $fields = [
    ['business_name', 'building', __('Salon or barber shop name'), 'text', 'organization', __('Bella Studio'), true],
    ['name', 'user-check', __('Your name'), 'text', 'name', __('Your full name'), true],
    ['email', 'mail', __('Email'), 'email', 'email', __('you@yoursalon.com'), true],
  ];
@endphp
<div class="auth-card {{ $errors->any() ? 'shake' : '' }}" data-animate>
  <img class="mark" src="/assets/brand/icon-192.png" alt="Salapp" width="52" height="52">
  <h1>{{ __('Start your free trial') }}</h1>
  <p class="sub">{{ __('14 days free · full access · no credit card required') }}</p>

  @if ($errors->any())
    <div class="callout danger" role="alert" style="margin-bottom:18px">
      {!! \App\Support\Icons::svg('alert', 18) !!}
      <div>{{ $errors->first() }}</div>
    </div>
  @endif

  <form method="POST" action="{{ route('signup.store') }}" id="signup-form" novalidate>
    @csrf
    <input type="hidden" name="stamp" value="{{ $stamp }}">
    <input type="hidden" name="timezone" id="tz" value="{{ old('timezone') }}">
    <div style="position:absolute;left:-9999px;height:0;overflow:hidden" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    @foreach ($fields as [$key, $icon, $label, $type, $auto, $ph, $req])
      <div class="field">
        <label class="label" for="{{ $key }}">{{ $label }}</label>
        <div class="input-group">
          <span class="lead">{!! \App\Support\Icons::svg($icon, 17) !!}</span>
          <input class="input" id="{{ $key }}" type="{{ $type }}" name="{{ $key }}" value="{{ old($key) }}" autocomplete="{{ $auto }}" @if ($req) required @endif maxlength="{{ $key === 'email' ? 160 : 120 }}" placeholder="{{ $ph }}" @if ($errors->has($key)) aria-invalid="true" @endif @if ($loop->first) autofocus @endif>
        </div>
        @error($key)<div class="error">{{ $message }}</div>@enderror
      </div>
    @endforeach

    <div class="field">
      <label class="label" for="password">{{ __('Password') }}</label>
      <div class="input-group">
        <span class="lead">{!! \App\Support\Icons::svg('lock', 17) !!}</span>
        <input class="input" id="password" type="password" name="password" autocomplete="new-password" required minlength="8" maxlength="72" placeholder="{{ __('At least 8 characters') }}" style="padding-right:46px" @if ($errors->has('password')) aria-invalid="true" @endif>
        <span class="trail"><button type="button" class="pw-toggle" data-toggle-password="#password" aria-label="{{ __('Show password') }}" aria-pressed="false">{!! \App\Support\Icons::svg('eye', 18) !!}</button></span>
      </div>
      @error('password')<div class="error">{{ $message }}</div>@enderror
    </div>

    <div class="field">
      <label class="label" for="phone">{{ __('Phone (optional)') }}</label>
      <div class="input-group">
        <span class="lead">{!! \App\Support\Icons::svg('phone', 17) !!}</span>
        <input class="input" id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="40" placeholder="+1 555 0100">
      </div>
      @error('phone')<div class="error">{{ $message }}</div>@enderror
    </div>

    <div class="field" style="margin-top:16px">
      <label class="check" style="align-items:flex-start">
        <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
        <span>{!! __('I agree to the :terms and :privacy.', ['terms' => '<a href="https://axcore.org/terms-conditions/" target="_blank" rel="noopener" style="font-weight:600;color:var(--indigo-600)">'.e(__('Terms')).'</a>', 'privacy' => '<a href="https://axcore.org/privacy-policy/" target="_blank" rel="noopener" style="font-weight:600;color:var(--indigo-600)">'.e(__('Privacy Policy')).'</a>']) !!}</span>
      </label>
      @error('terms')<div class="error">{{ $message }}</div>@enderror
    </div>

    <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:20px">{{ __('Start free trial') }} {!! \App\Support\Icons::svg('arrow-right', 18) !!}</button>
    <p class="sub" style="margin:12px 0 0;text-align:center;font-size:13px">{{ __('No credit card needed. Cancel any time.') }}</p>
  </form>

  <p class="alt">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
</div>
<script>
(function () {
  try { var z = Intl.DateTimeFormat().resolvedOptions().timeZone; var el = document.getElementById('tz'); if (z && el && !el.value) el.value = z; } catch (e) {}
})();
</script>
@endsection

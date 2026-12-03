<!DOCTYPE html>
<html lang="{{ \Axcore\CoreSaas\Support\Locales::htmlLang() }}" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#2a041c">
<title>@yield('title') · Salapp</title>
@include('partials.theme-head')
<link rel="icon" href="/assets/brand/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="/assets/brand/favicon-32.png">
<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="stylesheet" href="/assets/app.css?v={{ $assetVersion }}">
</head>
<body>
<div class="auth">
  <section class="auth-art" aria-hidden="true">
    <span class="shape s1"></span><span class="shape s2"></span><span class="shape s3"></span><span class="stripe"></span>
    <a class="logo" href="/"><img src="/assets/brand/salapp-logo-white.png" alt="Salapp" width="168" height="56"></a>
    <h2>{{ __('Your salon,') }} <span>{{ __('fully booked.') }}</span></h2>
    <p class="lead">{{ __('Online booking, a calendar your whole team loves, deposits and refunds that run themselves.') }}</p>
    <div class="auth-points">
      <div><span class="ic">{!! \App\Support\Icons::svg('calendar', 18) !!}</span>{{ __('One calendar for every chair') }}</div>
      <div><span class="ic">{!! \App\Support\Icons::svg('credit-card', 18) !!}</span>{{ __('Deposits that cut no-shows') }}</div>
      <div><span class="ic">{!! \App\Support\Icons::svg('users', 18) !!}</span>{{ __('A client file for every guest') }}</div>
    </div>
    <div class="made">
      <img src="/assets/brand/axcore-mark-white.png" alt="" width="20" height="20">
      <span>{{ __('Built by') }} <a href="https://axcore.org" target="_blank" rel="noopener">Axcore Solutions</a></span>
    </div>
  </section>

  <main class="auth-main">
    <div class="guest-tools"><x-theme-toggle /><x-lang-switch /></div>
    @yield('content')
    <div class="auth-foot">
      © {{ date('Y') }} Salapp · {{ __('Powered by') }} <a href="https://axcore.org" target="_blank" rel="noopener">Axcore Solutions · axcore.org</a>
      · <a href="https://axcore.org/privacy-policy/" target="_blank" rel="noopener">{{ __('Privacy') }}</a>
    </div>
  </main>
</div>
@php
  $flash = [];
  if (session('status')) $flash[] = ['type' => 'success', 'title' => session('status'), 'message' => null];
@endphp
<div class="toasts" aria-live="polite"></div>
@include('partials.i18n')
<script type="application/json" id="flash-data">@json($flash)</script>
<script src="/assets/app.js?v={{ $assetVersion }}" defer></script>
</body>
</html>

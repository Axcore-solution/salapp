<!DOCTYPE html>
<html lang="{{ \Axcore\CoreSaas\Support\Locales::htmlLang() }}" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title') · {{ $org->name }}</title>
<meta name="description" content="@yield('description', __('Book your appointment online at :salon.', ['salon' => $org->name]))">
<meta name="theme-color" content="{{ $org->brandColor() }}">
@include('partials.theme-head')
<link rel="icon" href="/assets/brand/favicon.ico" sizes="any">
<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">
<link rel="stylesheet" href="/assets/app.css?v={{ $assetVersion }}">
@yield('head')
<style>
  :root{--brand:{{ $org->brandColor() }}}
  body{background:radial-gradient(60% 40% at 0% 0%,rgba(122,31,86,.10),transparent 60%),radial-gradient(50% 40% at 100% 0%,rgba(176,94,69,.10),transparent 60%),var(--bg)}
  .pub-top{display:flex;align-items:center;gap:12px;max-width:1080px;margin:0 auto;padding:14px 20px 0;min-height:58px}
  .pub-top .brand{display:flex;align-items:center;gap:12px;min-width:0}
  .pub-top img{max-height:42px;max-width:180px;width:auto}
  .pub-top b{font:600 16px var(--font-display);min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .pub-lang{margin-left:auto;display:flex;gap:4px;align-items:center;flex:none}
  .pub-wrap{max-width:1080px;margin:0 auto;padding:18px 20px 60px}
  .pub-foot{max-width:1080px;margin:0 auto;padding:0 20px 36px;font-size:12.5px;color:var(--ink-400);display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px}
  .pub-foot a{font-weight:600;color:var(--ink-500)}
  @media (max-width:640px){.pub-top{padding:10px 14px 0}.pub-wrap{padding:12px 14px 40px}.pub-foot{padding:0 14px 28px}.pub-lang .lang-btn span,.pub-lang .lang-btn .faint{display:none}}
</style>
</head>
<body class="@yield('body-class')">
<header class="pub-top">
  <a class="brand" href="{{ route('salon.public', $org->slug) }}" aria-label="{{ $org->name }}">
    @if ($org->logoUrl())<img src="{{ $org->logoUrl() }}" alt="{{ $org->name }}">@else<span class="avatar c1" aria-hidden="true">{{ $org->initials() }}</span>@endif
    @hasSection('hide-brand-name')
    @else
      <b>{{ $org->name }}</b>
    @endif
  </a>
  <span class="pub-lang"><x-theme-toggle /><x-lang-switch /></span>
</header>
<main class="pub-wrap" id="content">@yield('content')</main>
<footer class="pub-foot">
  <span>{{ $org->address }}{{ $org->phone ? ' · '.$org->phone : '' }}</span>
  <span>{{ __('Online booking by Salapp') }} · {{ __('Powered by') }} <a href="https://axcore.org" target="_blank" rel="noopener">Axcore Solutions</a></span>
</footer>
@php
  $flash = [];
  if (session('status')) $flash[] = ['type' => 'success', 'title' => session('status'), 'message' => session('status_detail')];
  if (session('notice')) $flash[] = ['type' => 'info', 'title' => session('notice'), 'message' => null];
  if (session('error')) $flash[] = ['type' => 'error', 'title' => session('error'), 'message' => null];
@endphp
<div class="toasts" aria-live="polite"></div>
<script type="application/json" id="flash-data">@json($flash)</script>
@include('partials.i18n')
<script src="/assets/app.js?v={{ $assetVersion }}" defer></script>
@yield('scripts')
</body>
</html>

@php
  $u = auth()->user();
  $isOwner = $u->hasRole('owner');
  $front = $u->hasAnyRole(['owner', 'reception']);
  $nav = [[__('Salon'), array_values(array_filter([
    ['dashboard', __('Dashboard'), 'dashboard', 'dashboard'],
    ['calendar', __('Calendar'), 'calendar', 'calendar*'],
    ['appointments.index', __('Appointments'), 'list', 'appointments.*'],
    $front ? ['clients.index', __('Clients'), 'users', 'clients.*'] : null,
    $front ? ['payments.index', __('Payments'), 'receipt', 'payments.index'] : null,
  ]))]];
  if ($isOwner) {
    $nav[] = [__('Menu and team'), [
      ['services.index', __('Services'), 'scissors', 'services.*'],
      ['staff.index', __('Staff'), 'user-check', 'staff.*'],
      ['team.index', __('Logins'), 'lock', 'team.*'],
    ]];
    $nav[] = [__('Finance'), [
      ['accounting.index', __('Accounting'), 'wallet', 'accounting.index'],
      ['accounting.report', __('Reports'), 'chart', 'accounting.report'],
    ]];
    $nav[] = [__('Account'), [
      ['settings.edit', __('Salon settings'), 'building', 'settings.*'],
      ['billing.index', __('Billing'), 'credit-card', 'billing.*'],
    ]];
  }
  $nav[count($nav) - 1][1][] = ['support.index', __('core-saas::support.nav'), 'info', 'support.*'];
  $flash = [];
  if (session('status')) $flash[] = ['type' => 'success', 'title' => session('status'), 'message' => session('status_detail')];
  if (session('notice')) $flash[] = ['type' => 'info', 'title' => session('notice'), 'message' => null];
  if (session('error')) $flash[] = ['type' => 'error', 'title' => session('error'), 'message' => null];
  if ($errors->any()) $flash[] = ['type' => 'error', 'title' => __('Please check the form'), 'message' => $errors->first()];
  $planLabel = $subscription
      ? ($subscription->status === 'trialing' && $subscription->trial_ends_at
          ? ($subscription->trial_ends_at->isPast() ? __('Trial ended') : __('Trial: :n days left', ['n' => max(1, (int) ceil(now()->diffInDays($subscription->trial_ends_at, false)))]))
          : ($subscription->plan === 'yearly' ? __('Yearly plan') : ($subscription->plan === 'monthly' ? __('Monthly plan') : ucfirst($subscription->plan))))
      : __('No plan');
  $trialLeft = $isOwner && $subscription && $subscription->status === 'trialing' && $subscription->trial_ends_at && $subscription->trial_ends_at->isFuture()
      ? max(1, (int) ceil(now()->diffInDays($subscription->trial_ends_at, false))) : null;
  $roleKey = $u->getRoleNames()->first() ?? 'staff';
  $roleLabel = ['owner' => __('Owner'), 'reception' => __('Front desk'), 'staff' => __('Staff')][$roleKey] ?? ucfirst($roleKey);
  $htmlLang = \Axcore\CoreSaas\Support\Locales::htmlLang();
  $searchRoute = $front ? route('clients.index') : route('appointments.index');
  $nameParts = preg_split('/\s+/u', trim((string) $u->name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];
  $shortName = \Illuminate\Support\Str::limit($nameParts[0], 16);
@endphp
<!DOCTYPE html>
<html lang="{{ $htmlLang }}" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#2a041c">
<title>@yield('title', __('Dashboard')) · Salapp</title>
@include('partials.theme-head')
<link rel="icon" href="/assets/brand/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="/assets/brand/favicon-32.png">
<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Salapp">
<link rel="preload" href="/assets/fonts/inter-latin-wght.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/app.css?v={{ $assetVersion }}">
<style>:root{--brand:#42052d}</style>
@stack('head')
</head>
<body>
<a class="sr-only" href="#content">{{ __('Skip to content') }}</a>
<div class="shell">
  <aside class="sidebar" id="sidebar" aria-label="{{ __('Main navigation') }}">
    <div class="sidebar-logo">
      <a href="{{ route('dashboard') }}" aria-label="{{ __('Salapp home') }}"><img class="logo-full" src="/assets/brand/salapp-logo-white.png" alt="Salapp" width="190" height="42"><img class="logo-mark" src="/assets/brand/salapp-mark-white.png" alt="Salapp" width="36" height="36"></a>
      <button class="sb-toggle" type="button" data-sb-toggle aria-controls="sidebar" aria-expanded="true" aria-label="{{ __('Collapse menu') }}" data-label-collapse="{{ __('Collapse menu') }}" data-label-expand="{{ __('Expand menu') }}"><x-icon name="panel-left" :size="18" /></button>
      <button class="btn btn-ghost btn-icon btn-sm menu-close" type="button" data-drawer-toggle aria-label="{{ __('Close menu') }}" style="color:#fff;display:none"><x-icon name="x" /></button>
    </div>

    @foreach ($nav as [$group, $items])
      <div class="nav-group">
        <div class="nav-label">{{ $group }}</div>
        @foreach ($items as [$route, $label, $icon, $pattern])
          <a href="{{ route($route) }}" data-nav-label="{{ $label }}" class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
            <x-icon :name="$icon" :size="19" />
            <span class="nl">{{ $label }}</span>
            @if ($route === 'appointments.index' && $overdueCount > 0)
              <span class="nav-count" title="{{ __('Clients checked in') }}">{{ $overdueCount }}</span>
            @endif
          </a>
        @endforeach
      </div>
    @endforeach

    <div class="sidebar-foot">
      @if (! is_null($trialLeft))
        <a href="{{ route('billing.index') }}" class="trial-chip" data-trial-chip><b>{{ trans_choice('{1} Free trial · :n day left|[2,*] Free trial · :n days left', $trialLeft, ['n' => $trialLeft]) }}</b><span>{{ __('Choose a plan') }} &rarr;</span></a>
      @endif
      <a href="{{ $isOwner ? route('settings.edit') : route('dashboard') }}" class="gym-card">
        @if ($org?->logoUrl())
          <span class="gym-logo"><img src="{{ $org->logoUrl() }}" alt=""></span>
        @else
          <span class="gym-logo initials">{{ $org?->initials() }}</span>
        @endif
        <span class="gtxt" style="min-width:0">
          <b>{{ $org?->name }}</b>
          <small>{{ $planLabel }}</small>
        </span>
      </a>
      <a class="made-by" href="https://axcore.org" target="_blank" rel="noopener">
        <img src="/assets/brand/axcore-mark-white.png" alt="" width="18" height="18"> <span class="mb-t">{{ __('Built by Axcore') }}</span>
      </a>
    </div>
  </aside>
  <div class="drawer-backdrop" aria-hidden="true"></div>

  <div class="main">
    <header class="topbar">
      <button class="btn btn-ghost btn-icon menu-btn" type="button" data-drawer-toggle aria-label="{{ __('Open menu') }}" aria-controls="sidebar"><x-icon name="menu" :size="22" /></button>
      <a class="mobile-brand" href="{{ route('dashboard') }}" aria-label="{{ __('Salapp home') }}"><img src="/assets/brand/icon-192.png" alt="" style="border-radius:9px"></a>
      <div class="crumbs">
        <small>{{ $org?->name }}</small>
        <strong>@yield('title', __('Dashboard'))</strong>
      </div>

      <form class="topbar-search" action="{{ $searchRoute }}" method="GET" role="search">
        <x-icon name="search" :size="17" />
        <input type="search" name="q" placeholder="{{ $front ? __('Search clients by name or phone') : __('Search appointments') }}" value="{{ request()->routeIs('clients.index', 'appointments.index') ? request('q') : '' }}" aria-label="{{ __('Search') }}">
        <kbd>/</kbd>
      </form>

      <div class="topbar-actions">
        <a href="{{ route('appointments.create') }}" class="btn btn-primary enroll-btn"><x-icon name="plus" :size="17" /> {{ __('New booking') }}</a>
        <x-theme-toggle class="hide-phone" />
        <x-lang-switch mode="portal" class="hide-phone" />
        <div class="dropdown acct">
          <button type="button" class="avatar-btn" data-dropdown-toggle aria-label="{{ __('Account menu') }}">
            <x-avatar :name="$u->name" />
            <span class="avatar-meta"><b>{{ $shortName }}</b><small>{{ $roleLabel }}</small></span>
            <x-icon name="chevron-down" :size="16" class="faint" />
          </button>
          <div class="menu" role="menu">
            <div class="acct-hd"><x-avatar :name="$u->name" /><span><b>{{ $u->name }}</b><small>{{ $u->email }}</small></span></div>
            <div class="sep"></div>
            @if ($isOwner)
              <a href="{{ route('settings.edit') }}" role="menuitem"><x-icon name="building" :size="17" /> {{ __('Salon settings') }}</a>
              <a href="{{ route('billing.index') }}" role="menuitem"><x-icon name="credit-card" :size="17" /> {{ __('Billing') }}</a>
            @endif
            <a href="{{ route('salon.public', $org->slug) }}" target="_blank" rel="noopener" role="menuitem"><x-icon name="external" :size="17" /> {{ __('Public booking page') }}</a>
            <div class="sep"></div>
            <div class="hd">{{ __('Theme') }}</div>
            <div class="theme-seg" role="group" aria-label="{{ __('Theme') }}">
              <button type="button" role="menuitemradio" data-theme-set="system" aria-pressed="false"><x-icon name="monitor" :size="17" />{{ __('System') }}</button>
              <button type="button" role="menuitemradio" data-theme-set="light" aria-pressed="false"><x-icon name="sun" :size="17" />{{ __('Light') }}</button>
              <button type="button" role="menuitemradio" data-theme-set="dark" aria-pressed="false"><x-icon name="moon" :size="17" />{{ __('Dark') }}</button>
            </div>
            <div class="only-phone">
              <div class="sep"></div>
              <div class="hd">{{ __('Language') }}</div>
              <div class="lang-chips">
                @foreach (\Axcore\CoreSaas\Support\Locales::ALL as $code => $row)
                  <a role="menuitem" href="{{ route('ui.lang', $code) }}" hreflang="{{ $row[2] }}" lang="{{ $row[2] }}" @if ($code === \Axcore\CoreSaas\Support\Locales::current()) aria-current="true" @endif>{{ $row[0] }}</a>
                @endforeach
              </div>
            </div>
            <div class="sep"></div>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" role="menuitem"><x-icon name="log-out" :size="17" /> {{ __('Log out') }}</button>
            </form>
          </div>
        </div>
      </div>
    </header>

    <main class="content" id="content">
      @if (! is_null($trialLeft) && request()->routeIs('dashboard'))
        <a href="{{ route('billing.index') }}" class="trial-strip" data-trial-strip><x-icon name="clock" :size="16" /><span>{{ trans_choice('{1} Free trial · :n day left|[2,*] Free trial · :n days left', $trialLeft, ['n' => $trialLeft]) }}</span><b>{{ __('Choose a plan') }} &rarr;</b></a>
      @endif
      @yield('content')
    </main>

    <footer class="app-footer">
      <span>© {{ date('Y') }} {{ $org?->name }}</span>
      <span>{{ __('Powered by') }} <a href="https://axcore.org" target="_blank" rel="noopener">Axcore Solutions · axcore.org</a></span>
    </footer>
  </div>
</div>

<nav class="bottom-nav" aria-label="{{ __('Quick navigation') }}">
  <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><x-icon name="dashboard" :size="21" />{{ __('Home') }}</a>
  <a href="{{ route('calendar') }}" class="{{ request()->routeIs('calendar*') ? 'active' : '' }}"><x-icon name="calendar" :size="21" />{{ __('Calendar') }}</a>
  <a href="{{ route('appointments.create') }}" aria-label="{{ __('New booking') }}"><span class="fab"><x-icon name="plus" :size="24" :stroke="2.4" /></span></a>
  <a href="{{ route('appointments.index') }}" class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}">
    <x-icon name="list" :size="21" />{{ __('Bookings') }}
    @if ($overdueCount > 0)<span class="badge-dot"></span>@endif
  </a>
  <button type="button" data-drawer-toggle><x-icon name="menu" :size="21" />{{ __('More') }}</button>
</nav>

<div class="toasts" aria-live="polite"></div>
<script type="application/json" id="flash-data">@json($flash)</script>
@include('partials.i18n')
<script src="/assets/app.js?v={{ $assetVersion }}" defer></script>
@stack('scripts')
</body>
</html>

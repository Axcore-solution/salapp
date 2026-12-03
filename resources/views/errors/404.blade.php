@extends('layouts.guest')
@section('title', __('Page not found'))
@section('content')
<div class="auth-card" data-animate style="text-align:center">
  <img class="mark" src="/assets/brand/icon-192.png" alt="Salapp" width="52" height="52" style="margin:0 auto 16px">
  <div style="font:700 56px/1 var(--font-display);color:var(--indigo-600)">404</div>
  <h1 style="margin-top:8px">{{ __('Page not found') }}</h1>
  <p class="sub">{{ __('The page you are looking for does not exist or has moved.') }}</p>
  <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="btn btn-primary btn-lg btn-block" style="margin-top:18px">{{ __('Back to home') }}</a>
</div>
@endsection

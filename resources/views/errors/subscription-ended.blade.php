@extends('layouts.guest')
@section('title', __('Subscription ended'))
@section('content')
<div class="auth-card" data-animate style="text-align:center">
  <img class="mark" src="/assets/brand/icon-192.png" alt="Salapp" width="52" height="52" style="margin:0 auto 16px">
  <h1>{{ __('The free trial has ended') }}</h1>
  <p class="sub">{{ __('Please ask the salon owner to choose a plan. Nothing is lost: all salon data is kept.') }}</p>
  <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:18px">{{ __('Log out') }}</button></form>
</div>
@endsection

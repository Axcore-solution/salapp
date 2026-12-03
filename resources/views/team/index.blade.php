@extends('layouts.app')
@section('title', __('Logins'))
@section('content')
<div class="page-head" data-animate><div><h1>{{ __('Logins') }}</h1><p>{{ __('Everyone who can sign in to this salon. Staff logins are created from the staff profile.') }}</p></div></div>
<div class="grid grid-main">
  <section class="card" data-animate style="--i:1">
    <div class="table-wrap"><table class="table responsive">
      <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th></th></tr></thead>
      <tbody>
        @foreach ($users as $u)
          @php $role = $u->roles->first()?->name; @endphp
          <tr>
            <td class="primary"><div class="cell-user"><x-avatar :name="$u->name" /><b>{{ $u->name }}</b></div></td>
            <td data-label="{{ __('Email') }}">{{ $u->email }}</td>
            <td data-label="{{ __('Role') }}"><span class="badge plain badge-info">{{ ['owner' => __('Owner'), 'reception' => __('Front desk'), 'staff' => __('Staff')][$role] ?? $role }}</span></td>
            <td>@if ($role !== 'owner' && $u->id !== auth()->id())<form method="POST" action="{{ route('team.destroy', $u->id) }}" data-confirm="{{ __('They will no longer be able to sign in.') }}" data-confirm-title="{{ __('Remove this login?') }}" data-confirm-label="{{ __('Remove') }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="{{ __('Remove login') }}"><x-icon name="trash" :size="16" /></button></form>@endif</td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
  </section>
  <section class="card card-pad" data-animate style="--i:2">
    <h3>{{ __('Add a front desk login') }}</h3>
    <p class="muted mt-2" style="font-size:13px">{{ __('Front desk sees all appointments, bookings, payments and clients, but not accounting, settings or billing.') }}</p>
    <form method="POST" action="{{ route('team.store') }}" class="mt-4" novalidate>
      @csrf
      <div class="field @error('name') has-error @enderror"><label class="label" for="t-name">{{ __('Name') }}</label><input class="input" id="t-name" name="name" required maxlength="120" value="{{ old('name') }}">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field @error('email') has-error @enderror"><label class="label" for="t-email">{{ __('Email') }}</label><input class="input" id="t-email" type="email" name="email" required value="{{ old('email') }}" autocomplete="off">@error('email')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field @error('password') has-error @enderror"><label class="label" for="t-pass">{{ __('Password') }}</label><input class="input" id="t-pass" type="text" name="password" required minlength="8" autocomplete="off">@error('password')<span class="error">{{ $message }}</span>@enderror</div>
      <button class="btn btn-primary btn-block" type="submit"><x-icon name="plus" :size="16" /> {{ __('Create login') }}</button>
    </form>
  </section>
</div>
@endsection

@extends('layouts.app')
@section('title', __('Services'))
@section('content')
@php $total = $categories->sum(fn ($c) => $c->services->count()) + $loose->count(); @endphp
<div class="page-head" data-animate>
  <div><h1>{{ __('Services') }}</h1><p>{{ __('Your menu: what clients can book, how long it takes and what it costs.') }}</p></div>
  <div class="page-actions">
    <x-export-menu dataset="services" />
    <a href="{{ route('services.create') }}" class="btn btn-primary"><x-icon name="plus" :size="17" /> {{ __('Add service') }}</a>
  </div>
</div>

<section class="card card-pad" data-animate style="--i:1;margin-bottom:18px">
  <form method="POST" action="{{ route('categories.store') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    @csrf
    <div class="field" style="flex:1;min-width:220px;margin:0"><label class="label" for="cat-name">{{ __('New category') }}</label><input class="input" id="cat-name" name="name" maxlength="80" placeholder="{{ __('For example: Hair, Beard, Nails') }}" required></div>
    <button class="btn btn-secondary" type="submit"><x-icon name="plus" :size="16" /> {{ __('Add category') }}</button>
  </form>
</section>

@if ($total === 0 && $categories->isEmpty())
  <div class="card"><x-empty-state icon="scissors" :title="__('Your menu is empty')" :text="__('Add a category, then your first service. Clients book from this list.')"><a class="btn btn-primary" href="{{ route('services.create') }}">{{ __('Add service') }}</a></x-empty-state></div>
@endif

@foreach ($categories as $i => $c)
  <section class="card" data-animate style="--i:{{ $i + 2 }};margin-bottom:18px;{{ $c->active ? '' : 'opacity:.7' }}">
    <div class="card-head">
      <form method="POST" action="{{ route('categories.update', $c) }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex:1">
        @csrf @method('PUT')
        <input class="input" style="height:36px;max-width:240px;font-weight:600" name="name" value="{{ $c->name }}" maxlength="80" aria-label="{{ __('Category name') }}">
        <input class="input" style="height:36px;width:80px" type="number" min="0" max="9999" name="sort" value="{{ $c->sort }}" aria-label="{{ __('Order') }}" title="{{ __('Order') }}">
        <label class="check"><input type="checkbox" name="active" value="1" @checked($c->active)> {{ __('Visible') }}</label>
        <button class="btn btn-ghost btn-sm" type="submit">{{ __('Save') }}</button>
      </form>
      <div class="page-actions">
        <a class="btn btn-secondary btn-sm" href="{{ route('services.create', ['category' => $c->id]) }}"><x-icon name="plus" :size="15" /> {{ __('Add service') }}</a>
        <form method="POST" action="{{ route('categories.destroy', $c) }}" data-confirm="{{ __('Its services stay on the menu without a category.') }}" data-confirm-title="{{ __('Delete this category?') }}" data-confirm-label="{{ __('Delete') }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="{{ __('Delete category') }}"><x-icon name="trash" :size="16" /></button></form>
      </div>
    </div>
    @include('services.partials.rows', ['rows' => $c->services])
  </section>
@endforeach

@if ($loose->count())
  <section class="card" data-animate style="--i:9;margin-bottom:18px">
    <div class="card-head"><div><h3>{{ __('Without a category') }}</h3></div></div>
    @include('services.partials.rows', ['rows' => $loose])
  </section>
@endif
@endsection

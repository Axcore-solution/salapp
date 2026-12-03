@extends('layouts.app')
@section('title', __('Accounting'))
@section('content')
@php $money = fn ($v) => \App\Support\Money::format($v); $sym = \App\Support\Money::symbol(); $step = \Axcore\CoreSaas\Support\Currencies::ALL[\App\Support\Fmt::currency()][3] === 0 ? '1' : '0.01'; @endphp
<div class="page-head" data-animate>
  <div><h1>{{ __('Accounting') }}</h1><p>{{ __('Money in, refunds and expenses.') }} {{ $period->label() }}</p></div>
  <div class="page-actions">
    <x-export-menu dataset="ledger" :params="['period' => $period->key]" :label="__('Export ledger')" />
    <a href="{{ route('accounting.report', ['period' => $period->key]) }}" class="btn btn-secondary"><x-icon name="chart" :size="17" /> {{ __('Reports') }}</a>
  </div>
</div>

<div style="margin-bottom:16px" data-animate>@include('accounting.partials.period-tabs')</div>

<div class="grid grid-4 kpis" style="margin-bottom:18px">
  <x-kpi :label="__('Money in (net of refunds)')" :value="$moneyIn" :money="true" icon="trending-up" tone="green" :i="1" :hint="__(':amount refunded', ['amount' => $money($refunds)])" />
  <x-kpi :label="__('Money out')" :value="$moneyOut" :money="true" icon="trending-down" tone="red" :i="2" :hint="__('Expenses')" />
  <x-kpi :label="__('Net')" :value="$moneyIn - $moneyOut" :money="true" icon="wallet" :tone="$moneyIn - $moneyOut >= 0 ? 'teal' : 'amber'" :i="3" :hint="trans_choice('{1} 1 entry|[0,*] :count entries', $entryCount, ['count' => $entryCount])" />
  <x-kpi :label="__('Deposits held')" :value="$deposits['held']" :money="true" icon="hourglass" tone="indigo" :i="4" :hint="__('Earned: :amount', ['amount' => $money($deposits['earned'])])" />
</div>

<div class="grid grid-main">
  <section class="card" data-animate style="--i:5">
    <div class="card-head"><div><h3>{{ __('Ledger') }}</h3><p>{{ __('Newest first.') }}{{ $entryCount > 80 ? ' '.__('Showing the latest 80.') : '' }}</p></div></div>
    <div class="list">
      @forelse ($entries as $e)
        <div class="list-item">
          <span class="icon-chip {{ $e->type === 'in' ? 'green' : 'red' }}"><x-icon :name="$e->type === 'in' ? 'trending-up' : 'trending-down'" :size="17" /></span>
          <div class="grow"><b>{{ $e->title }}</b><small>{{ $e->sub }} · {{ \App\Support\Fmt::date($e->date) }}</small></div>
          @if ($e->appointment)<a class="btn btn-ghost btn-sm btn-icon" href="{{ route('appointments.show', $e->appointment) }}" title="{{ __('Open appointment') }}" aria-label="{{ __('Open appointment') }}"><x-icon name="external" :size="16" /></a>@endif
          @if ($e->expense)<form method="POST" action="{{ route('accounting.expenses.destroy', $e->expense) }}" data-confirm="{{ __('This removes the expense from your books.') }}" data-confirm-title="{{ __('Delete this expense?') }}" data-confirm-label="{{ __('Delete') }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="{{ __('Delete expense') }}"><x-icon name="trash" :size="16" /></button></form>@endif
          <span class="amt" style="color:{{ $e->type === 'in' ? 'var(--green-700)' : 'var(--red-600)' }}">{{ $e->type === 'in' ? '+' : '-' }}{{ $money($e->amount) }}</span>
        </div>
      @empty
        <x-empty-state icon="wallet" :title="__('No entries in this period')" :text="__('Payments and expenses will show up here.')" />
      @endforelse
    </div>
  </section>

  <section class="card" id="expense" data-animate style="--i:6">
    <div class="card-head">
      <div><h3>{{ __('Record an expense') }}</h3><p>{{ __('Rent, products, salaries and more.') }}</p></div>
      <x-export-menu dataset="expenses" :params="['period' => $period->key]" :label="__('Expenses')" />
    </div>
    <form method="POST" action="{{ route('accounting.expenses.store') }}" novalidate>
      @csrf
      <div class="card-body">
        <div class="fields" style="grid-template-columns:1fr">
          <div class="field"><label class="label" for="category">{{ __('Category') }}</label>
            <select class="select" id="category" name="category">@foreach ($categories as $key => $label)<option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>@endforeach</select></div>
          <div class="field @error('amount') has-error @enderror"><label class="label" for="amount">{{ __('Amount') }}</label>
            <div class="input-group"><span class="lead">{{ $sym }}</span><input class="input" id="amount" name="amount" type="number" step="{{ $step }}" min="0" inputmode="decimal" value="{{ old('amount') }}" required placeholder="{{ $step === '1' ? '0' : '0.00' }}"></div>@error('amount')<span class="error">{{ $message }}</span>@enderror</div>
          <div class="field"><label class="label" for="description">{{ __('Description') }} <span class="opt">{{ __('(optional)') }}</span></label><input class="input" id="description" name="description" value="{{ old('description') }}" placeholder="{{ __('For example: October rent') }}"></div>
          <div class="field @error('spent_on') has-error @enderror"><label class="label" for="spent_on">{{ __('Date') }}</label><input class="input" id="spent_on" type="date" name="spent_on" value="{{ old('spent_on', \App\Support\SalonTime::today()->toDateString()) }}" required></div>
        </div>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-primary btn-block"><x-icon name="plus" :size="17" /> {{ __('Add expense') }}</button></div>
    </form>
  </section>
</div>
@endsection

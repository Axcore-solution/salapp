@extends('layouts.app')
@section('title', __('Payments'))
@section('content')
@php $dec = \Axcore\CoreSaas\Support\Currencies::ALL[\App\Support\Fmt::currency()][3]; @endphp
<div class="page-head" data-animate>
  <div><h1>{{ __('Payments') }}</h1><p>{{ $period->label() }}</p></div>
  <div class="page-actions"><x-export-menu dataset="payments" :params="['period' => $period->key]" /></div>
</div>
<div class="tabs" style="margin-bottom:16px" data-animate>
  @foreach (\App\Support\Period::optionLabels() as $k => $label)<a href="{{ route('payments.index', ['period' => $k]) }}" class="{{ $period->key === $k ? 'active' : '' }}">{{ $label }}</a>@endforeach
</div>
<div class="kpis kpis-3">
  <x-kpi :label="__('Received')" :value="$in" :money="true" :decimals="$dec" icon="dollar" tone="green" :i="1" :hint="$period->label()" />
  <x-kpi :label="__('Refunded')" :value="$out" :money="true" :decimals="$dec" icon="refresh" tone="red" :i="2" :hint="__('Returned to clients')" />
  <x-kpi :label="__('Net')" :value="$in - $out" :money="true" :decimals="$dec" icon="wallet" tone="indigo" :i="3" :hint="__('Received minus refunded')" />
</div>
<section class="card" data-animate style="--i:4">
  @if ($payments->count())
    <div class="table-wrap"><table class="table responsive">
      <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Client') }}</th><th>{{ __('Type') }}</th><th>{{ __('Method') }}</th><th class="text-right">{{ __('Amount') }}</th><th></th></tr></thead>
      <tbody>
        @foreach ($payments as $p)
          <tr>
            <td data-label="{{ __('Date') }}" class="nowrap">{{ \App\Support\Fmt::dateTime(\App\Support\SalonTime::local($p->paid_at)) }}</td>
            <td class="primary"><b>{{ $p->appointment?->name }}</b><small class="muted" style="display:block">{{ $p->appointment?->staff?->name }}</small></td>
            <td data-label="{{ __('Type') }}"><span class="badge plain {{ $p->isRefund() ? 'badge-danger' : 'badge-success' }}">{{ \App\Models\Payment::kindLabels()[$p->kind] ?? $p->kind }}</span></td>
            <td data-label="{{ __('Method') }}">{{ \App\Models\Payment::methodLabel($p->method) }}</td>
            <td data-label="{{ __('Amount') }}" class="text-right nowrap" style="{{ $p->isRefund() ? 'color:var(--red-600)' : '' }}">{{ $p->isRefund() ? '-' : '' }}{{ \App\Support\Money::format($p->amount()) }}</td>
            <td>@if ($p->appointment)<a class="btn btn-ghost btn-sm" href="{{ route('appointments.show', $p->appointment_id) }}">{{ __('Open') }}</a>@endif</td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $payments->links('pagination.salapp') }}
  @else
    <x-empty-state icon="wallet" :title="__('No payments in this period')" />
  @endif
</section>
@endsection

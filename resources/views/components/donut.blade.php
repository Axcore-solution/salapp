@props(['segments' => [], 'centerValue' => '', 'centerLabel' => ''])
@php
  $r = 52; $c = 2 * M_PI * $r; $total = max(0.0001, collect($segments)->sum('value')); $offset = 0;
@endphp
<div class="donut-wrap">
  <svg class="donut" width="150" height="150" viewBox="0 0 150 150" role="img" aria-label="{{ $centerLabel }}">
    <circle cx="75" cy="75" r="{{ $r }}" fill="none" stroke="var(--ink-100)" stroke-width="16" />
    @foreach ($segments as $i => $seg)
      @php $len = $seg['value'] / $total * $c; @endphp
      @if ($seg['value'] > 0)
        <circle class="seg" style="--i:{{ $i }}" cx="75" cy="75" r="{{ $r }}" stroke="{{ $seg['color'] }}"
          stroke-dasharray="{{ round(max(0, $len - 2), 2) }} {{ round($c, 2) }}" stroke-dashoffset="{{ round(-$offset, 2) }}"
          data-tip="{{ $seg['label'] }}: {{ $seg['value'] }}" data-tip-sub="{{ \App\Support\Fmt::number(round($seg['value'] / $total * 100)) }}% {{ __('of total') }}" />
      @endif
      @php $offset += $len; @endphp
    @endforeach
    <text x="75" y="72" text-anchor="middle" style="font:600 24px var(--font-display);fill:var(--ink-900)">{{ $centerValue }}</text>
    <text x="75" y="92" text-anchor="middle" style="font:500 11px var(--font-body);fill:var(--ink-400)">{{ $centerLabel }}</text>
  </svg>
  <div class="donut-legend">
    @foreach ($segments as $seg)
      <div><i style="background:{{ $seg['color'] }}"></i>{{ $seg['label'] }}<b>{{ $seg['value'] }}</b></div>
    @endforeach
  </div>
</div>

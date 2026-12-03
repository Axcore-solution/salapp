@props([
  'label', 'value' => 0, 'prefix' => '', 'suffix' => '', 'decimals' => 0, 'icon' => 'chart', 'tone' => 'indigo',
  'delta' => null, 'deltaLabel' => null, 'hint' => null, 'display' => null, 'href' => null, 'alert' => false, 'i' => 0, 'invert' => false, 'money' => false,
])
@php
  $tag = $href ? 'a' : 'div';
  if ($money) {
    $cur = \App\Support\Fmt::currency();
    $sym = \App\Support\Fmt::symbol($cur);
    $decimals = \Axcore\CoreSaas\Support\Currencies::ALL[$cur][3];
    if (\Axcore\CoreSaas\Support\Locales::base() === 'en') {
      $prefix = $sym.((strlen($sym) > 1 || $sym === '₹') ? ' ' : '');
      $suffix = '';
    } else {
      $prefix = '';
      $suffix = "\u{00A0}".$sym;
    }
  }
  $deltaLabel ??= __('vs last month');
  $shown = ($value < 0 ? '-' : '').$prefix.\App\Support\Fmt::number(abs($value), $decimals).$suffix;
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="card kpi lift tone-{{ $tone }} {{ $alert ? 'alert' : '' }}" data-animate style="--i:{{ $i }}">
  <div class="kpi-top">
    <span class="kpi-label">{{ $label }}</span>
    <span class="kpi-icon"><x-icon :name="$icon" :size="20" /></span>
  </div>
  @if (! is_null($display))
    <div class="kpi-value kpi-text">{{ $display }}</div>
  @else
    <div class="kpi-value tabular" data-count="{{ $value }}" data-prefix="{{ $prefix }}" data-suffix="{{ $suffix }}" data-decimals="{{ $decimals }}">{{ $shown }}</div>
  @endif
  <div class="kpi-foot">
    @if (! is_null($delta))
      @php
        $good = $invert ? $delta <= 0 : $delta >= 0;
        $cls = abs($delta) < 0.5 ? 'flat' : ($good ? 'up' : 'down');
      @endphp
      <span class="delta {{ $cls }}"><x-icon :name="$delta >= 0 ? 'trending-up' : 'trending-down'" :size="13" :stroke="2.4" />{{ \App\Support\Fmt::number(abs(round($delta))) }}%</span>
      <span class="hide-sm">{{ $deltaLabel }}</span>
    @elseif ($hint)
      <span>{{ $hint }}</span>
    @endif
    {{ $slot }}
  </div>
</{{ $tag }}>

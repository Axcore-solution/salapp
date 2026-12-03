@props(['labels' => [], 'series' => [], 'money' => true, 'height' => 240, 'width' => 640])
@php
  $W = (int) $width; $H = (int) $height; $padL = 52; $padR = 10; $padT = 14; $padB = 30;
  $plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
  $all = collect($series)->flatMap(fn ($s) => $s['values']);
  $scale = \App\Support\Money::niceScale((float) max(1, $all->max() ?? 0));
  $n = max(1, count($labels)); $groupW = $plotW / $n; $k = max(1, count($series));
  $barW = min(24, ($groupW * 0.62) / $k); $gap = 5;
  $groupInner = $k * $barW + ($k - 1) * $gap;
  $sym = \App\Support\Money::symbol();
  $i = 0;
@endphp
<svg class="chart" viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="{{ __('Chart') }}">
  @for ($t = 0; $t <= 4; $t++)
    @php $v = $scale['step'] * $t; $y = $padT + $plotH - ($v / $scale['max']) * $plotH; @endphp
    <line class="gridline" x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ round($y, 1) }}" y2="{{ round($y, 1) }}" />
    <text class="axis" x="{{ $padL - 10 }}" y="{{ round($y + 4, 1) }}" text-anchor="end">{{ $money ? $sym.\App\Support\Money::short($v) : \App\Support\Money::short($v) }}</text>
  @endfor
  @foreach ($labels as $g => $label)
    @php $gx = $padL + $g * $groupW + ($groupW - $groupInner) / 2; @endphp
    @foreach ($series as $s => $ser)
      @php
        $val = (float) ($ser['values'][$g] ?? 0);
        $h = $scale['max'] > 0 ? ($val / $scale['max']) * $plotH : 0;
        $x = $gx + $s * ($barW + $gap);
      @endphp
      @if ($h > 0)
        <rect class="bar" style="--i:{{ $i++ }}" x="{{ round($x, 1) }}" y="{{ round($padT + $plotH - $h, 1) }}" width="{{ round($barW, 1) }}" height="{{ round($h, 1) }}" rx="5" fill="{{ $ser['color'] }}"
          data-tip="{{ $ser['name'] }}: {{ $money ? \App\Support\Money::format($val) : \App\Support\Fmt::number($val) }}" data-tip-sub="{{ $label }}" />
      @endif
    @endforeach
    <text class="axis" x="{{ round($padL + $g * $groupW + $groupW / 2, 1) }}" y="{{ $H - 8 }}" text-anchor="middle">{{ $label }}</text>
  @endforeach
</svg>

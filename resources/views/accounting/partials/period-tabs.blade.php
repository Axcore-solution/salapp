<div class="tabs" role="tablist" aria-label="{{ __('Period') }}">
  @foreach (\App\Support\Period::optionLabels() as $k => $label)
    <a href="{{ route(request()->route()->getName(), ['period' => $k]) }}" class="{{ $period->key === $k ? 'active' : '' }}" @if ($period->key === $k) aria-current="true" @endif>{{ $label }}</a>
  @endforeach
</div>

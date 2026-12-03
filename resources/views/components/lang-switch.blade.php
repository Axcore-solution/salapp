{{-- Language dropdown. mode "query": links to the current URL with ?lang= (public/guest pages, remembered in a cookie).
     mode "portal": /ui-language/{code}, which also saves the choice on the signed-in clinic. --}}
@props(['mode' => 'query', 'align' => 'right'])
@php
  $cur = \Axcore\CoreSaas\Support\Locales::current();
  $href = fn ($code) => $mode === 'portal' ? route('ui.lang', $code) : request()->fullUrlWithQuery(['lang' => $code]);
@endphp
<div {{ $attributes->merge(['class' => 'dropdown lang-switch']) }}>
  <button type="button" class="btn btn-ghost btn-sm lang-btn" data-dropdown-toggle aria-label="{{ __('Language') }}" title="{{ __('Language') }}">
    <x-icon name="globe" :size="16" /> <span>{{ \Axcore\CoreSaas\Support\Locales::ALL[$cur][1] }}</span> <x-icon name="chevron-down" :size="14" class="faint" />
  </button>
  <div class="menu" role="menu" style="{{ $align === 'left' ? 'right:auto;left:0;transform-origin:top left' : '' }};min-width:180px">
    <div class="hd">{{ __('Language') }}</div>
    @foreach (\Axcore\CoreSaas\Support\Locales::ALL as $code => $row)
      <a role="menuitem" href="{{ $href($code) }}" hreflang="{{ $row[2] }}" lang="{{ $row[2] }}" @if ($code === $cur) aria-current="true" style="font-weight:700;color:var(--ink-900)" @endif>
        {{ $row[0] }} @if ($code === $cur)<small>✓</small>@endif
      </a>
    @endforeach
  </div>
</div>

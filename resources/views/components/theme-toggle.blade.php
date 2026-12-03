{{-- Quick light/dark switch (the three-way System/Light/Dark control lives in the account menu). --}}
<button type="button" {{ $attributes->merge(['class' => 'btn btn-ghost btn-icon theme-quick']) }} data-theme-quick aria-label="{{ __('Switch theme') }}" title="{{ __('Switch theme') }}">
  <x-icon name="sun" :size="19" class="i-sun" /><x-icon name="moon" :size="19" class="i-moon" />
</button>

@props(['icon' => 'sparkles', 'title', 'text' => null])
<div class="empty">
  <div class="art"><x-icon :name="$icon" :size="34" :stroke="1.6" /></div>
  <h3>{{ $title }}</h3>
  @if ($text)<p>{{ $text }}</p>@endif
  {{ $slot }}
</div>

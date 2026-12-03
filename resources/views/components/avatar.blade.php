@props(['name' => '?', 'size' => ''])
@php
  $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
  $initials = mb_strtoupper(mb_substr($parts[0], 0, 1).(count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
  $tone = 'c'.((crc32((string) $name) % 6) + 1);
@endphp
<span {{ $attributes->merge(['class' => "avatar {$size} {$tone}"]) }} aria-hidden="true">{{ $initials }}</span>

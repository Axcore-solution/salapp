@props(['name', 'size' => 18, 'stroke' => 2])
{!! \App\Support\Icons::svg($name, (int) $size, (float) $stroke, (string) $attributes->get('class', '')) !!}

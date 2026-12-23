@props(['name', 'size' => 24])
<img {{ $attributes->merge(['class' => 'icon']) }} src="{{ asset("icons/{$name}.svg") }}" alt="" width="{{ $size }}" height="{{ $size }}">

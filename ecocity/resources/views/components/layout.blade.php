@props([
    'title',
    'description',
    'public' => false,
    'canonical' => null,
    'image' => asset('images/hero.jpg'),
    'static' => false,
])
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — EcoCity</title>
    <meta name="description" content="{{ $description }}">
    @if ($public)
        @php($canonical ??= url()->current())
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="EcoCity">
        <meta property="og:locale" content="ru_RU">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:image" content="{{ $image }}">
        <meta property="og:url" content="{{ $canonical }}">
    @else
        <meta name="robots" content="noindex">
    @endif
    <link rel="icon" href="{{ asset('images/ecocity-emblem.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#content">Перейти к содержимому</a>
    <x-site-header :static="$static" />
    <main id="content" tabindex="-1">
        @unless ($static)
            <x-flash />
        @endunless
        {{ $slot }}
    </main>
    <x-site-footer />
</body>
</html>

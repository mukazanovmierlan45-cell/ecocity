@props(['code', 'title', 'static' => false])
<x-layout :title="$title" description="Страница ошибки сайта EcoCity." :static="$static">
    <div class="container container--narrow section">
        <p class="muted">Ошибка {{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $slot }}</p>
        <a class="button" href="{{ url('/') }}">На главную</a>
    </div>
</x-layout>

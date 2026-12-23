@php($logo = asset('images/ecocity-logo.svg'))
<header class="site-header">
    <div class="container site-header__top">
        <a class="site-header__logo" href="{{ route('home') }}">
            <img src="{{ $logo }}" alt="EcoCity — на главную" width="168" height="48">
        </a>

        <nav class="nav nav--account" aria-label="Учётная запись">
            <x-nav-links :links="$accountLinks" />
            @if ($user)
                <x-logout-form />
            @endif
        </nav>

        {{-- Мобильное меню на details/summary работает без JavaScript. --}}
        <details class="menu">
            <summary class="menu__toggle">Меню</summary>
            <nav class="menu__panel" aria-label="Мобильное меню">
                <x-nav-links :links="[...$mainLinks, ...$accountLinks]" />
                @if ($user)
                    <x-logout-form />
                @endif
            </nav>
        </details>
    </div>

    <nav class="nav nav--main" aria-label="Основное меню">
        <div class="container">
            <x-nav-links :links="$mainLinks" />
        </div>
    </nav>
</header>

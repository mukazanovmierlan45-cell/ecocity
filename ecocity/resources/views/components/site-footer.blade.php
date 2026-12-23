@php($contacts = config('ecocity.contacts'))
<footer class="site-footer">
    <div class="container site-footer__grid">
        <div>
            <img src="{{ asset('images/ecocity-logo-white.svg') }}" alt="EcoCity" width="168" height="48">
            <p>Чистый город начинается с тебя.</p>
        </div>
        <div>
            <h2 class="site-footer__title">Контакты</h2>
            <address>
                <p>{{ $contacts['address'] }}</p>
                <p><a href="tel:{{ preg_replace('/[^+\d]/', '', $contacts['phone']) }}">{{ $contacts['phone'] }}</a></p>
                <p><a href="mailto:{{ $contacts['email'] }}">{{ $contacts['email'] }}</a></p>
                <p>{{ $contacts['hours'] }}</p>
            </address>
        </div>
        <nav aria-label="Разделы сайта">
            <h2 class="site-footer__title">Разделы</h2>
            <ul>
                @foreach (['home' => 'Главная', 'about' => 'О компании', 'events.index' => 'Мероприятия', 'volunteer' => 'Как стать волонтёром'] as $name => $label)
                    @if (Route::has($name))
                        <li><a href="{{ route($name) }}">{{ $label }}</a></li>
                    @endif
                @endforeach
            </ul>
        </nav>
        <nav aria-label="Социальные сети">
            <h2 class="site-footer__title">Мы в соцсетях</h2>
            <ul>
                <li><a href="https://instagram.com/ecocity.example" rel="noopener">Instagram</a></li>
                <li><a href="https://t.me/ecocity_example" rel="noopener">Telegram</a></li>
                <li><a href="https://youtube.com/@ecocity.example" rel="noopener">YouTube</a></li>
            </ul>
        </nav>
    </div>
    <p class="container site-footer__copyright">© {{ \App\Support\LocalTime::now()->year }} EcoCity. Все права защищены.</p>
</footer>

<x-layout title="Вход" description="Вход на платформу EcoCity для волонтёров и капитанов команд.">
    <x-page-title title="Вход" />
    <div class="container container--narrow section">
        <form class="form" method="post" action="{{ route('login.store') }}">
            @csrf
            <x-field name="email" type="email" label="Электронная почта" required autocomplete="email" />
            <x-field name="password" type="password" label="Пароль" required autocomplete="current-password" />
            <label class="choice">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Запомнить меня</span>
            </label>
            <button class="button" type="submit">Войти</button>
        </form>
        <p class="section">Ещё нет учётной записи? <a href="{{ route('register') }}">Зарегистрируйтесь</a>.</p>
    </div>
</x-layout>

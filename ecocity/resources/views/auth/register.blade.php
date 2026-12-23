<x-layout title="Регистрация" description="Создайте учётную запись EcoCity, чтобы вступить в команду и участвовать в уборках.">
    <x-page-title title="Регистрация" lead="Создайте учётную запись, чтобы вступить в команду или собрать свою." />
    <div class="container container--narrow section">
        <form class="form" method="post" action="{{ route('register.store') }}">
            @csrf
            <x-field name="name" label="Имя" required autocomplete="name" maxlength="100" />
            <x-field name="email" type="email" label="Электронная почта" required autocomplete="email" maxlength="255" />
            <x-field name="phone" type="tel" label="Телефон" hint="Например, +7 (701) 123-45-67" required autocomplete="tel" />
            <x-field name="password" type="password" label="Пароль" hint="Не менее 8 символов, хотя бы одна буква и одна цифра" required autocomplete="new-password" minlength="8" maxlength="72" />
            <x-field name="password_confirmation" type="password" label="Повторите пароль" required autocomplete="new-password" />
            <button class="button" type="submit">Зарегистрироваться</button>
        </form>
        <p class="section">Уже зарегистрированы? <a href="{{ route('login') }}">Войдите</a>.</p>
    </div>
</x-layout>

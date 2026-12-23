<x-layout title="Смена пароля" description="Смена пароля учётной записи EcoCity.">
    <x-page-title title="Смена пароля" lead="После смены пароля сеансы на других устройствах завершатся." />
    <div class="container container--narrow section">
        <form class="form" method="post" action="{{ route('profile.password.update') }}">
            @csrf
            @method('PUT')
            <x-field name="current_password" type="password" label="Текущий пароль" required autocomplete="current-password" />
            <x-field name="password" type="password" label="Новый пароль" hint="Не менее 8 символов, хотя бы одна буква и одна цифра" required autocomplete="new-password" minlength="8" maxlength="72" />
            <x-field name="password_confirmation" type="password" label="Повторите новый пароль" required autocomplete="new-password" />
            <button class="button" type="submit">Сменить пароль</button>
        </form>
    </div>
</x-layout>

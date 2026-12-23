<x-layout title="Редактирование профиля" description="Изменение имени, телефона и электронной почты.">
    <x-page-title title="Редактирование профиля" />
    <div class="container container--narrow section">
        <form class="form" method="post" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')
            <x-field name="name" label="Имя" :value="$user->name" required autocomplete="name" maxlength="100" />
            <x-field name="email" type="email" label="Электронная почта" :value="$user->email" required autocomplete="email" maxlength="255" />
            <x-field name="phone" type="tel" label="Телефон" :value="\App\Support\Phone::format($user->phone)" required autocomplete="tel" />
            <div class="button-row">
                <button class="button" type="submit">Сохранить</button>
                <a href="{{ route('profile.show') }}">Отмена</a>
            </div>
        </form>
    </div>
</x-layout>

<x-layout title="Как стать волонтёром" description="Пять шагов до первой уборки: познакомьтесь с EcoCity, подайте заявку, найдите команду и выберите мероприятие." :image="asset('images/volunteer.jpg')" public>
    <x-page-title title="Как стать волонтёром" lead="Присоединиться к сообществу EcoCity легко: всего пять шагов." />

    <div class="container section columns columns--equal">
        <ol class="steps">
            <li><strong>Познакомьтесь с EcoCity.</strong> Узнайте о <a href="{{ route('about') }}">наших направлениях и принципах</a>.</li>
            <li><strong>Подайте предварительную заявку</strong> на этой странице или сразу <a href="{{ route('register') }}">зарегистрируйтесь на платформе</a>.</li>
            <li><strong>Создайте команду или вступите в существующую</strong> — с друзьями, коллегами или однокурсниками.</li>
            <li><strong>Выберите подходящее <a href="{{ route('events.index') }}">мероприятие</a></strong> в удобное время и в удобном районе.</li>
            <li><strong>Примите участие в составе команды.</strong> Инвентарь и инструктаж мы обеспечим.</li>
        </ol>
        <img class="rounded" src="{{ asset('images/volunteer.jpg') }}" alt="Волонтёр EcoCity приглашает присоединиться" width="1200" height="800">
    </div>

    <section class="container container--narrow section" id="application" aria-labelledby="application-title">
        <h2 id="application-title">Предварительная заявка волонтёра</h2>

        @auth
            <div class="alert alert--success">
                <p>Вы уже участник сообщества EcoCity, заявка не нужна. <a href="{{ url('/teams') }}">Выберите команду</a> и приходите на мероприятие.</p>
            </div>
        @else
            <p>Поля со звёздочкой (*) обязательны. После рассмотрения заявки координатор напишет вам на почту.</p>
            @if ($errors->first('email') === __('messages.email_taken'))
                <p class="alert alert--warning">У вас уже есть учётная запись. <a href="{{ route('login') }}">Перейти на страницу входа</a></p>
            @endif

            <form class="form" method="post" action="{{ route('volunteer.store') }}">
                @csrf
                <x-field name="name" label="Имя и фамилия" hint="Например, Айгерим Садыкова" required autocomplete="name" maxlength="100" />
                <x-field name="email" type="email" label="Электронная почта" hint="name@example.com" required autocomplete="email" maxlength="255" />
                <x-field name="phone" type="tel" label="Номер телефона" hint="Например, +7 (701) 123-45-67" required autocomplete="tel" />

                <x-choices name="format" type="radio" label="Формат участия" :options="$formats" required />
                <x-field name="team_name" label="Название команды" hint="Заполните, если участвуете в составе команды" maxlength="50" />

                <x-field name="direction_id" type="select" label="Предпочтительное направление" :options="['' => 'Выберите направление'] + $directions->all()" required />
                <x-choices name="slots" type="checkbox" label="Удобное время для участия" :options="$slots" required />
                <x-field name="comment" type="textarea" label="Комментарий" maxlength="1000" />

                <div class="trap" aria-hidden="true">
                    <label for="website">Не заполняйте это поле</label>
                    <input id="website" name="{{ \App\Http\Requests\VolunteerApplicationRequest::TRAP }}" type="text" tabindex="-1" autocomplete="off">
                </div>

                <div class="field">
                    <label class="choice">
                        <input type="checkbox" name="consent" value="1" required @checked(old('consent')) @error('consent') aria-invalid="true" aria-describedby="consent-error" @enderror>
                        <span>Я согласен на обработку персональных данных *</span>
                    </label>
                    @error('consent')
                        <p class="field__error" id="consent-error">{{ $message }}</p>
                    @enderror
                </div>

                <button class="button" type="submit">Отправить заявку</button>
            </form>
        @endauth
    </section>
</x-layout>

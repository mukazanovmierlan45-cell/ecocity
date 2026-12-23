<x-layout title="Чистый город начинается с тебя" description="EcoCity объединяет жителей, которые хотят видеть свой город чистым и зелёным: уборки парков, улиц и берегов, озеленение." public>
    <section class="hero">
        <div class="container">
            <div class="hero__text">
                <h1>Сделаем наш город чище вместе</h1>
                <p>EcoCity объединяет неравнодушных жителей. Присоединяйтесь к уборке парков, скверов и берегов рек: каждый час вашего времени делает город лучше.</p>
                <div class="button-row">
                    @if (! $user)
                        <a class="button button--accent" href="{{ route('volunteer') }}">Стать волонтёром</a>
                        <a class="button button--outline" href="{{ route('events.index') }}">Посмотреть мероприятия</a>
                    @elseif ($nextEvent)
                        <a class="button button--accent" href="{{ route('events.show', $nextEvent) }}">Ближайшее мероприятие команды: {{ $nextEvent->title }}</a>
                    @elseif ($team || $user->isAdmin())
                        <a class="button button--accent" href="{{ route('events.index') }}">Выбрать мероприятие</a>
                    @else
                        <a class="button button--accent" href="{{ url('/teams') }}">Найти команду</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="container section" aria-labelledby="mission-title">
        <div class="columns columns--equal">
            <div>
                <h2 id="mission-title">Наша миссия</h2>
                <p>Мы хотим, чтобы забота о городе стала ежедневной привычкой каждого жителя, а участие в экологических инициативах — простым и доступным.</p>
            </div>
            <div>
                <h3>Наши цели</h3>
                <ul>
                    <li>Регулярно убирать парки, скверы, улицы и берега водоёмов.</li>
                    <li>Вовлекать жителей всех возрастов в экологические инициативы.</li>
                    <li>Увеличивать количество зелёных насаждений.</li>
                    <li>Развивать культуру раздельного сбора отходов.</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="section--mint" aria-labelledby="benefits-title">
        <div class="container">
            <h2 id="benefits-title">Почему стоит присоединиться</h2>
            <ul class="tiles tiles--three">
                @foreach ([
                    ['check', 'Видимый результат', 'Уже после первой уборки вы увидите, как меняется любимое место в городе.'],
                    ['team', 'Новые друзья', 'Вы работаете в команде единомышленников и знакомитесь с теми, кому близки ваши интересы.'],
                    ['clock', 'Гибкий график', 'Выбирайте мероприятия в будни или выходные, утром или вечером.'],
                    ['heart', 'Опыт и сертификаты', 'Вы получаете сертификат волонтёра и подтверждённые часы участия.'],
                    ['hand-heart', 'Всё необходимое', 'Перчатки, мешки, инвентарь и инструктаж по безопасности — на месте.'],
                    ['sprout', 'Забота о будущем', 'Вы делаете город лучше для себя, близких и следующих поколений.'],
                ] as [$icon, $title, $text])
                    <li class="tile">
                        <x-icon :name="$icon" :size="48" />
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="container section" aria-labelledby="events-title">
        <h2 id="events-title">Ближайшие мероприятия</h2>
        @if ($events->isEmpty())
            <p class="empty">Сейчас нет запланированных мероприятий. Загляните позже: мы уже готовим новые.</p>
        @else
            <div class="cards">
                @foreach ($events as $event)
                    <x-event-card :event="$event" heading="h3" />
                @endforeach
            </div>
        @endif
        <p class="section"><a href="{{ route('events.index') }}">Все экологические мероприятия</a></p>
    </section>

    <x-stats :totals="$totals" />

    @guest
        <section class="container section" aria-labelledby="join-title">
            <div class="callout">
                <h2 id="join-title">Готовы изменить город к лучшему?</h2>
                <p>Заполните короткую заявку, создайте команду или вступите в существующую и приходите на первую уборку уже в ближайшие выходные.</p>
                <a class="button button--accent" href="{{ route('volunteer') }}#application">Подать заявку</a>
            </div>
        </section>
    @endguest
</x-layout>

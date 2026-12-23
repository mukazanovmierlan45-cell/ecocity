<x-layout title="О компании" description="EcoCity организует уборку парков, улиц и берегов водоёмов и помогает волонтёрам объединяться в команды." :image="asset('images/about-team.jpg')" public>
    <x-page-title title="О компании EcoCity" lead="Мы организуем экологические мероприятия и помогаем жителям города действовать вместе." />

    <section class="container section" aria-labelledby="who-title">
        <div class="columns columns--equal">
            <div>
                <h2 id="who-title">Кто мы</h2>
                <p>EcoCity проводит уборку городских территорий, парков, скверов и берегов рек и озёр. Мы привлекаем волонтёров, запускаем экологические инициативы и помогаем добровольцам собраться в команды.</p>
                <p>Мы работаем вместе с городскими службами, школами, университетами и бизнесом. Каждое мероприятие готовим заранее: согласуем территорию, обеспечиваем участников инвентарём и организуем вывоз собранного мусора.</p>
            </div>
            <img class="rounded" src="{{ asset('images/about-team.jpg') }}" alt="Команда волонтёров EcoCity на уборке" width="1200" height="800">
        </div>
    </section>

    <section class="container section" aria-labelledby="mission-title">
        <h2 id="mission-title">Миссия и принципы</h2>
        <p class="prose">Наша миссия — сделать заботу о городской среде привычкой каждого жителя.</p>
        <ul class="prose">
            <li><strong>Открытость.</strong> Участвовать в мероприятиях может каждый, кому исполнилось 14 лет.</li>
            <li><strong>Безопасность.</strong> Каждое мероприятие начинается с инструктажа, все участники получают средства защиты.</li>
            <li><strong>Ответственность.</strong> Мы сортируем собранный мусор и отправляем его на переработку.</li>
            <li><strong>Командная работа.</strong> Вместе мы успеваем больше, чем поодиночке.</li>
            <li><strong>Уважение к природе.</strong> Мы бережём растения, животных и водоёмы.</li>
        </ul>
    </section>

    <section class="section--mint" aria-labelledby="directions-title">
        <div class="container">
            <h2 id="directions-title">Направления деятельности</h2>
            <ul class="tiles">
                @foreach ($directions as $direction)
                    <li class="tile">
                        <x-icon :name="$direction->icon" :size="48" />
                        <h3>{{ $direction->name }}</h3>
                        <p>{{ $direction->description }}</p>
                        <p><a href="{{ route('events.index', ['direction' => $direction->id]) }}">Мероприятия направления: {{ $direction->events_count }}</a></p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="container section" aria-labelledby="value-title">
        <div class="columns columns--equal">
            <img class="rounded" src="{{ asset('images/event-sorting.jpg') }}" alt="Волонтёры сортируют собранные отходы" width="1200" height="800" loading="lazy">
            <div>
                <h2 id="value-title">Почему волонтёрство важно</h2>
                <p>Волонтёры — сердце EcoCity. Городские службы не всегда успевают поддерживать порядок везде, и помощь жителей позволяет быстрее справляться с загрязнением.</p>
                <p>А тот, кто однажды убирал парк, уже не бросит в нём мусор. Так волонтёрство меняет отношение людей к своему городу.</p>
            </div>
        </div>
    </section>

    <x-stats :totals="$totals" />
</x-layout>

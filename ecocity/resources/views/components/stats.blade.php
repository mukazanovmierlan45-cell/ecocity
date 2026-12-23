@props(['totals'])
<section {{ $attributes->merge(['class' => 'section--mint']) }} aria-labelledby="stats-title">
    <div class="container">
        <h2 id="stats-title">EcoCity в цифрах</h2>
        <dl class="stats">
            @foreach ([
                'volunteers' => 'волонтёров на платформе',
                'teams' => 'действующих команд',
                'events' => 'завершённых мероприятий',
                'attended' => 'участий в уборках и посадках',
            ] as $key => $label)
                <div><dt>{{ $label }}</dt><dd>{{ number_format($totals[$key], 0, ',', ' ') }}</dd></div>
            @endforeach
        </dl>
    </div>
</section>

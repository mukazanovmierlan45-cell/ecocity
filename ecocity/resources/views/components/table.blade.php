{{-- Широкая таблица прокручивается внутри контейнера, страница остаётся на месте. --}}
@props(['label', 'wide' => true])
<div class="table-wrap" role="region" aria-label="{{ $label }}" tabindex="0">
    <table {{ $attributes->class(['table', 'table--wide' => $wide]) }}>
        {{ $slot }}
    </table>
</div>

{{-- Поле панели фильтров: значение берётся из проверенных параметров запроса. --}}
@props(['name', 'label', 'value' => '', 'type' => 'text', 'options' => null])
<div class="field">
    <label class="field__label" for="filter-{{ $name }}">{{ $label }}</label>
    @if ($options)
        <select class="field__control" id="filter-{{ $name }}" name="{{ $name }}">
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $optionValue === (string) $value)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @else
        <input id="filter-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" {{ $attributes->merge(['class' => 'field__control']) }}>
    @endif
</div>

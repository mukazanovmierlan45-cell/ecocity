{{-- Поле формы: подпись, подсказка и ошибка, связанная через aria-describedby. --}}
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'options' => null,
    'bag' => 'default',
    'id' => null,
])
@php
    $id ??= 'field-'.$name;
    $error = $errors->getBag($bag)->first($name);
    // Значения прошлой отправки относятся только к той форме, где случилась ошибка.
    $current = $type === 'password' ? null : ($bag === 'default' || $errors->getBag($bag)->any() ? old($name, $value) : $value);
    $current = is_scalar($current) ? $current : null;
    $describedBy = implode(' ', array_filter([$hint ? "$id-hint" : null, $error ? "$id-error" : null]));
    $attributes = $attributes->merge(array_filter([
        'class' => 'field__control',
        'aria-describedby' => $describedBy ?: null,
        'aria-invalid' => $error ? 'true' : null,
    ]));
@endphp
<div class="field">
    <label class="field__label" for="{{ $id }}">{{ $label }}@if ($required)<span class="field__mark" aria-hidden="true"> *</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes->merge(['rows' => 5]) }}>{{ $current }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes }}>
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $optionValue === (string) $current)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if (! in_array($type, ['password', 'file'])) value="{{ $current }}" @endif @required($required) {{ $attributes }}>
    @endif
    @if ($hint)
        <p class="field__hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="field__error" id="{{ $id }}-error">{{ $error }}</p>
    @endif
</div>

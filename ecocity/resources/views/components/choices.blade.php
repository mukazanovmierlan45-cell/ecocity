{{-- Группа переключателей или флажков; варианты берутся из перечисления. --}}
@props(['name', 'type', 'label', 'options', 'required' => false])
@php
    $selected = (array) old($name, []);
    $error = $errors->first($name) ?: $errors->first($name.'.*');
@endphp
<fieldset class="fieldset" @if ($error) aria-describedby="{{ $name }}-error" @endif>
    <legend>{{ $label }}@if ($required)<span class="field__mark" aria-hidden="true"> *</span>@endif</legend>
    @foreach ($options as $option)
        <label class="choice">
            <input type="{{ $type }}" name="{{ $name }}{{ $type === 'checkbox' ? '[]' : '' }}" value="{{ $option->value }}" @checked(in_array($option->value, $selected, true)) @required($required && $type === 'radio')>
            <span>{{ $option->label() }}</span>
        </label>
    @endforeach
    @if ($error)
        <p class="field__error" id="{{ $name }}-error">{{ $error }}</p>
    @endif
</fieldset>

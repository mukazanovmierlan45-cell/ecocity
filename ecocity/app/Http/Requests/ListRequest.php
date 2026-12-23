<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

/**
 * Параметры списков из адресной строки. Неверное значение не приводит к ошибке:
 * фильтр просто не применяется.
 */
abstract class ListRequest extends FormRequest
{
    /** @return array<string, mixed> */
    abstract public function rules(): array;

    /** @return array<string, mixed> */
    public function filters(): array
    {
        $valid = Arr::only($this->getValidatorInstance()->valid(), array_keys($this->rules()));

        return array_filter($valid, fn ($value) => $value !== null && $value !== '');
    }

    protected function failedValidation(Validator $validator): void {}
}

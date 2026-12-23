<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ContactRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use ContactRules;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...$this->contactRules(),
            'password' => ['required', 'string', 'confirmed', 'max:72', Password::min(8)->letters()->numbers()],
        ];
    }
}

<?php

namespace App\Http\Requests\Concerns;

use App\Support\Phone;
use App\Support\Text;
use Illuminate\Validation\Rule;

/**
 * Общие правила имени, почты и телефона для регистрации, профиля и заявки волонтёра.
 */
trait ContactRules
{
    protected function prepareForValidation(): void
    {
        $values = [];

        if (is_string($name = $this->input('name'))) {
            $values['name'] = Text::squish($name);
        }

        if (is_string($email = $this->input('email'))) {
            $values['email'] = mb_strtolower(trim($email));
        }

        if (is_string($phone = $this->input('phone'))) {
            $values['phone'] = Phone::normalize($phone) ?? $phone;
        }

        $this->merge($values);
    }

    /** @return array<string, list<mixed>> */
    protected function contactRules(?int $ignoreUserId = null): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\- ]+$/u'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreUserId)],
            'phone' => ['required', 'string', 'regex:/^\+7\d{10}$/', Rule::unique('users', 'phone')->ignore($ignoreUserId)],
        ];
    }

    /** @return array<string, string> */
    protected function contactMessages(): array
    {
        return [
            'name.regex' => __('validation.custom.name_letters'),
            'email.unique' => __('messages.email_taken'),
            'phone.regex' => __('validation.custom.phone_format'),
            'phone.unique' => __('messages.phone_taken'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->contactMessages();
    }
}

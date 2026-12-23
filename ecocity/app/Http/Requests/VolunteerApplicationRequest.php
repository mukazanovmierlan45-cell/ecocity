<?php

namespace App\Http\Requests;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Http\Requests\Concerns\ContactRules;
use App\Models\VolunteerApplication;
use App\Support\Text;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VolunteerApplicationRequest extends FormRequest
{
    /** Скрытое поле-ловушка: человек его не видит и не заполняет. */
    public const TRAP = 'website';

    use ContactRules {
        prepareForValidation as prepareContacts;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareContacts();

        if (is_string($team = $this->input('team_name'))) {
            $this->merge(['team_name' => Text::squish($team)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = $this->contactRules();
        $rules['name'][] = 'regex:/^\S*\p{L}\S*( \S*\p{L}\S*)+$/u';
        $rules['email'][] = function (string $attribute, mixed $value, Closure $fail) {
            if (VolunteerApplication::pending()->where('email', $value)->exists()) {
                $fail(__('messages.application_pending'));
            }
        };

        return [
            ...$rules,
            'format' => ['required', 'string', Rule::enum(ParticipationFormat::class)],
            // При индивидуальном участии название не проверяется и не сохраняется.
            'team_name' => ['exclude_unless:format,'.ParticipationFormat::Team->value, 'required', 'string', 'min:3', 'max:50'],
            'direction_id' => ['required', 'integer', Rule::exists('directions', 'id')],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*' => ['string', 'distinct', Rule::enum(TimeSlot::class)],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...$this->contactMessages(),
            'name.regex' => __('validation.custom.name_full'),
            'slots.required' => __('validation.custom.slots_required'),
            'consent.accepted' => __('validation.custom.consent'),
        ];
    }

    public function isTrapped(): bool
    {
        return filled($this->input(self::TRAP));
    }
}

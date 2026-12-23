<?php

namespace App\Http\Requests;

use App\Models\Team;
use App\Support\Text;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Создание и редактирование команды.
 */
class TeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team ? $this->user()->can('manage', $team) : $this->user()->can('create', Team::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($name = $this->input('name'))) {
            $this->merge(['name' => Text::squish($name)]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'min:3', 'max:50', $this->uniqueName(...)],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'Название', 'description' => 'Описание'];
    }

    private function uniqueName(string $attribute, mixed $value, Closure $fail): void
    {
        if (Team::activeNamed($value)->whereKeyNot($this->route('team')?->id)->exists()) {
            $fail(__('messages.team_name_taken'));
        }
    }
}

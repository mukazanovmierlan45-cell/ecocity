<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageRegistrations', $this->route('event'));
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'present' => ['nullable', 'array', 'max:1000'],
            'present.*' => ['integer'],
        ];
    }

    /** @return list<int> */
    public function presentIds(): array
    {
        return array_map(intval(...), array_values($this->validated('present') ?? []));
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use Illuminate\Validation\Rule;

class EventListRequest extends ListRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'direction' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', Rule::enum(EventStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:150'],
            'available' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', 'in:date,seats_desc,seats_asc'],
        ];
    }
}

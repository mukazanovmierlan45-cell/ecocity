<?php

namespace App\Http\Requests;

use App\Models\VolunteerApplication;

class ApplicationListRequest extends ListRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', VolunteerApplication::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', 'in:all,pending,approved,rejected'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }
}

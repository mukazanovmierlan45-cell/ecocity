<?php

namespace App\Http\Requests;

class TeamListRequest extends ListRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:50'],
            'available' => ['nullable', 'boolean'],
            'disbanded' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', 'in:name,-name,members,-members'],
        ];
    }
}

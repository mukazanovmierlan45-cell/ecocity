<?php

namespace App\Http\Requests;

use App\Models\User;

class UserListRequest extends ListRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'team' => ['nullable', 'string', 'in:with,without'],
            'status' => ['nullable', 'string', 'in:active,blocked'],
            'sort' => ['nullable', 'string', 'in:name,-name,created,-created'],
        ];
    }
}

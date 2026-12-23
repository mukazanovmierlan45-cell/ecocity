<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectJoinRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['comment' => ['nullable', 'string', 'max:500']];
    }
}

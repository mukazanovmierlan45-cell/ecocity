<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ContactRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    use ContactRules;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return $this->contactRules($this->user()->id);
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExcludeRegistrationRequest extends FormRequest
{
    protected $errorBag = 'exclude';

    public function authorize(): bool
    {
        return $this->user()->can('manageRegistrations', $this->route('event'));
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:10', 'max:1000']];
    }
}

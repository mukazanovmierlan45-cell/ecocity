<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferCaptaincyRequest extends FormRequest
{
    protected $errorBag = 'transfer';

    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer'],
            'current_password' => ['required', 'string', 'current_password'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['user_id' => 'Новый капитан'];
    }
}

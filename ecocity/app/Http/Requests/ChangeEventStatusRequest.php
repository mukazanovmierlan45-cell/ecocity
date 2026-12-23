<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeEventStatusRequest extends FormRequest
{
    protected $errorBag = 'status';

    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('event'));
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $cancelling = $this->input('status') === EventStatus::Cancelled->value
            && $this->route('event')->status->canTransitionTo(EventStatus::Cancelled);

        return [
            'status' => ['required', 'string', Rule::enum(EventStatus::class)],
            'comment' => $cancelling
                ? ['required', 'string', 'min:10', 'max:1000']
                : ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['status' => 'Новый статус', 'comment' => 'Комментарий или причина отмены'];
    }

    public function status(): EventStatus
    {
        return EventStatus::from($this->validated('status'));
    }
}

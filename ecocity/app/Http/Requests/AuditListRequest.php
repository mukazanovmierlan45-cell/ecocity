<?php

namespace App\Http\Requests;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Validation\Rule;

class AuditListRequest extends ListRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', AuditLog::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'user' => ['nullable', 'string', 'max:255'],
            'object' => ['nullable', 'string', Rule::in(array_keys(__('audit.objects')))],
            'action' => ['nullable', 'string', Rule::enum(AuditAction::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}

<?php

namespace App\Http\Requests;

class ReportRequest extends ListRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view-reports');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}

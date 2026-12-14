<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivityLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => [
                'nullable',
                'string',
                Rule::in([
                    'security',
                    'profile',
                    'projects',
                    'proposals',
                    'contracts',
                    'payments',
                    'messages',
                    'system',
                ]),
            ],
            'severity' => [
                'nullable',
                'string',
                Rule::in([
                    'info',
                    'warning',
                    'critical',
                ]),
            ],
            'event_key' => [
                'nullable',
                'string',
                'max:120',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }
}
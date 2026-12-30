<?php

namespace App\Http\Requests\Freelancer;

use App\Rules\NameRule;
use Illuminate\Foundation\Http\FormRequest;

class WorkExperienceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('patch')
            ? ['sometimes', 'required']
            : 'required';

        return [
            'province_id' => [
                $required,
                'exists:provinces,id',
            ],
            'company_name' => [
                $required,
                'string',
                'min:2',
                'max:255',
                new NameRule(),
            ],
            'position' => [
                $required,
                'string',
                'min:2',
                'max:255',
                new NameRule(),
            ],
            'start_year' => [
                $required,
                'numeric',
            ],
            'end_year' => [
                'sometimes',
                'nullable',
                'numeric',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'province_id' => 'استان',
            'company_name' => 'نام شرکت/سازمان',
            'position' => 'سمت',
            'start_year' => 'سال شروع',
            'end_year' => 'سال پایان',
        ];
    }
}
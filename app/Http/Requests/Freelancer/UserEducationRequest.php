<?php

namespace App\Http\Requests\Freelancer;

use App\Rules\NameRule;
use Illuminate\Foundation\Http\FormRequest;

class UserEducationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('patch');

        $required = $isUpdate
            ? ['sometimes', 'required']
            : 'required';

        return [
            'province_id' => [
                $required,
                'exists:provinces,id',
            ],
            'university_name' => [
                $required,
                'string',
                'min:2',
                'max:255',
                new NameRule(),
            ],
            'field_of_study' => [
                $required,
                'string',
                'min:2',
                'max:255',
                new NameRule(),
            ],
            'degree' => [
                $required,
                'string',
                'min:2',
                'max:100',
                new NameRule(),
            ],
            'start_year' => [
                $required,
                'numeric',
            ],
            'end_year' => [
                $isUpdate ? 'sometimes' : 'nullable',
                'nullable',
                'numeric',
                'different:start_year',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'province_id' => 'استان',
            'university_name' => 'نام دانشگاه',
            'field_of_study' => 'رشته تحصیلی',
            'degree' => 'مقطع تحصیلی',
            'start_year' => 'سال شروع',
            'end_year' => 'سال پایان',
        ];
    }
}
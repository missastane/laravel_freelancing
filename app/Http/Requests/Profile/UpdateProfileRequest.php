<?php

namespace App\Http\Requests\Profile;

use App\Rules\NameRule;
use App\Rules\NationalCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // \Log::info(request()->all());
        return [
            'first_name' => [
                'sometimes',
                'required',
                'string',
                'min:1',
                'max:120',
                new NameRule(),
            ],

            'last_name' => [
                'sometimes',
                'required',
                'string',
                'min:1',
                'max:120',
                new NameRule(),
            ],

            'national_code' => [
                'sometimes',
                'required',
                new NationalCode(),
                Rule::unique('users', 'national_code')
                    ->ignore($this->user()->id),
            ],

            'profile_photo_path' => [
                'sometimes',
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,gif',
            ],

            'birth_date' => [
                'sometimes',
                'required',
                'numeric',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'نام',
            'last_name' => 'نام خانوادگی',
            'national_code' => 'کد ملی',
            'profile_photo_path' => 'تصویر آواتار',
            'birth_date' => 'تاریخ تولد',
        ];
    }
}
<?php

namespace App\Http\Requests\Profile;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'country_id' => [
                'required',
                'integer',
                Rule::exists('countries', 'id')->where('is_active', true),
            ],
            'province_id' => [
                'nullable',
                'integer',
                Rule::exists('provinces', 'id')
                    ->where('country_id', $this->input('country_id')),
            ],
            'city_id' => [
                'nullable',
                'integer',
                Rule::exists('cities', 'id')
                    ->where('province_id', $this->input('province_id')),
            ],
        ];
    }
}
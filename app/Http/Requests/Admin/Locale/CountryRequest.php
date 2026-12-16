<?php

namespace App\Http\Requests\Admin\Locale;

use App\Rules\CountryCodeRule;
use App\Rules\NameRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CountryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $country = $this->route('country');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                'min:2',
                new NameRule(),
            ],

            'code' => [
                'nullable',
                'string',
                new CountryCodeRule(),
                Rule::unique('countries', 'code')
                    ->ignore($country?->id),
            ],
        ];
    }
}
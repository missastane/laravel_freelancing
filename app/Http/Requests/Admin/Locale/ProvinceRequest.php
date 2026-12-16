<?php

namespace App\Http\Requests\Admin\Locale;

use App\Rules\NameRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProvinceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $province = $this->route('province');

        $countryId = $province
            ? $province->country_id
            : $this->input('country_id');

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                new NameRule(),
                Rule::unique('provinces', 'name')
                    ->where('country_id', $countryId)
                    ->ignore($province?->id),
            ],

            'country_id' => $province
                ? ['prohibited']
                : ['required', 'integer', 'exists:countries,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'نام استان',
            'country_id' => 'کشور',
        ];
    }
}
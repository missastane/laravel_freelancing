<?php

namespace App\Http\Requests\Admin\Locale;

use App\Http\Requests\SearchRequest;

class ProvinceIndexRequest extends SearchRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
        ]);
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'country_id' => 'کشور',
        ]);
    }
}
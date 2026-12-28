<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function sortableColumns(): array
    {
        return [
            'created_at',
            'id',
            'updated_at',
        ];
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort_by' => [
                'nullable',
                'string',
                Rule::in($this->sortableColumns()),
            ],
            'sort_dir' => ['nullable', Rule::in(['desc', 'asc'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'search' => 'عبارت جستجو',
        ];
    }
}
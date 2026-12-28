<?php

namespace App\Http\Requests\Admin\Market;

use App\Http\Requests\SearchRequest;
use Illuminate\Foundation\Http\FormRequest;

class ProjectFilterRequest extends SearchRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function sortableColumns(): array
    {
        return array_merge(parent::sortableColumns(), [
            'title',
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'status' => ['nullable', 'string', 'in:pending,processing,completed'],
            'category_id' => ['nullable', 'exists:project_categories,id'],
        ]);
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'status' => 'وضعیت',
            'category_id' => 'دسته بندی',
        ]);
    }
}

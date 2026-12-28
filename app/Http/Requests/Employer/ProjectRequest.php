<?php

namespace App\Http\Requests\Employer;

use Illuminate\Foundation\Http\FormRequest;

class ProjectRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('skills'))) {
            $this->merge([
                'skills' => explode(',', $this->input('skills')),
            ]);
        }

        $files = $this->file('files');

        if ($files && !is_array($files)) {
            $this->files->set('files', [$files]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH');

        $required = $isUpdate
            ? 'sometimes|required|'
            : 'required|';

        return [
            'title' => $required . 'string|min:2|max:255|regex:/^[ا-یa-zA-Z0-9\-۰-۹ء-ي.,، ]+$/u',

            'description' => $required . 'string|min:5|max:1000|regex:/^[ا-یa-zA-Z0-9\-۰-۹ء-ي.,،?!؟ ]+$/u',

            'project_category_id' => $required . 'exists:project_categories,id',

            'duration_time' => $required . 'integer',

            'amount' => $required . 'numeric',

            'files' => $isUpdate
                ? 'sometimes|nullable|array'
                : 'nullable|array',

            'files.*' => 'nullable|file|mimes:png,jpg,jpeg,gif,pdf,doc,docsx,mp4,mkv,avi|max:20480',

            'skills' => $required . 'array|min:1',

            'skills.*' => 'required|integer|exists:skills,id',

            'is_scope_changed' => $isUpdate
                ? 'sometimes|boolean'
                : 'prohibited',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'عنوان',
            'description' => 'توضیحات',
            'project_category_id' => 'دسته بندی پروژه',
            'duration_time' => 'زمان پیشنهادی',
            'amount' => 'بودجه',
            'files.*' => 'فایل',
            'files' => 'فایل ها',
            'skills' => 'مهارت ها',
            'skills.*' => 'مهارت',
            'is_scope_changed' => 'تغییر اساسی پروژه',
        ];
    }
}
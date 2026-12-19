<?php

namespace App\Http\Requests\Profile;

use App\Rules\PlainTextRule;
use Illuminate\Foundation\Http\FormRequest;

class AboutMeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'gender' => [
                'sometimes',
                'required',
                'in:1,2',
            ],
            'about_me' => [
                'sometimes',
                'required',
                'string',
                'max:500',
                new PlainTextRule(),
            ],
        ];
    }
    public function attributes()
    {
        return [
            'gender' => 'جنسیت',
            'about_me' => 'درباره من',
        ];
    }
}

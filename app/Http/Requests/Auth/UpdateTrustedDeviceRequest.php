<?php

namespace App\Http\Requests\Auth;

use App\Rules\SafeTitleRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTrustedDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'device_name' => [
                'present',
                'nullable',
                'string',
                'max:100',
                new SafeTitleRule(),
            ],
        ];
    }
}
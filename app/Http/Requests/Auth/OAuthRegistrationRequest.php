<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class OAuthRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'registration_token' => ['required', 'string'],
            'role' => ['required', 'integer', 'in:1,2'],
            'client_type' => ['required', 'string', 'in:web,mobile'],
            'trusted_device_token' => ['nullable', 'string'],
        ];
    }
}

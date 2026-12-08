<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class OAuthRedirectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_type' => [
                'required',
                'string',
                'in:web,mobile',
            ],
            'code_challenge' => [
                'required',
                'string',
                'regex:/\A[A-Za-z0-9_-]{43}\z/',
            ],
        ];
    }

}
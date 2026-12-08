<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class OAuthMobileExchangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'regex:/\A[A-Za-z0-9_-]{43}\z/',
            ],

            'code_verifier' => [
                'required',
                'string',
                'regex:/\A[A-Za-z0-9._~-]{43,128}\z/',
            ],
        ];
    }
}

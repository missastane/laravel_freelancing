<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserLoginAlertSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login_alerts_email' => ['sometimes', 'required', 'boolean'],
            'login_alerts_in_app' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
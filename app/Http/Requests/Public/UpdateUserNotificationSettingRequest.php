<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserNotificationSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Delivery channels
            'in_app_enabled' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'email_enabled' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'sms_enabled' => [
                'sometimes',
                'required',
                'boolean',
            ],

            // Push is not supported yet.
            'push_enabled' => [
                'prohibited',
            ],

            // Quiet hours
            'quiet_hours_enabled' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'quiet_hours_start' => [
                'sometimes',
                'required',
                'date_format:H:i',
            ],

            'quiet_hours_end' => [
                'sometimes',
                'required',
                'date_format:H:i',
            ],

            'timezone' => [
                'sometimes',
                'required',
                'timezone',
            ],

            // Digest
            'digest_enabled' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'digest_cadence' => [
                'sometimes',
                'required',
                Rule::in(['daily', 'weekly']),
            ],
        ];
    }
}

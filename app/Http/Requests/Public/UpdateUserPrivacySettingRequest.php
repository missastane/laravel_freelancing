<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserPrivacySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $role = $this->user()->active_role;

        $rules = [
            'shared' => [
                'sometimes',
                'array:show_online_status,show_last_seen,who_can_message,allow_attachments,show_reviews',
            ],
            'shared.show_online_status' => ['sometimes', 'boolean'],
            'shared.show_last_seen' => ['sometimes', 'boolean'],
            'shared.who_can_message' => [
                'sometimes',
                Rule::in(['everyone', 'nobody']),
            ],
            'shared.allow_attachments' => ['sometimes', 'boolean'],
            'shared.show_reviews' => ['sometimes', 'boolean'],

            'role_settings' => ['sometimes', 'array'],
        ];

        if ($role === 'freelancer') {
            $rules['role_settings'] = [
                'sometimes',
                'array:allow_search_indexing,profile_visibility,show_hourly_rate,show_availability',
            ];

            $rules += [
                'role_settings.allow_search_indexing' => ['sometimes', 'boolean'],
                'role_settings.profile_visibility' => [
                    'sometimes',
                    Rule::in(['public', 'platform', 'private']),
                ],
                'role_settings.show_hourly_rate' => ['sometimes', 'boolean'],
                'role_settings.show_availability' => ['sometimes', 'boolean'],
            ];
        } elseif ($role === 'employer') {
            $rules['role_settings'] = [
                'sometimes',
                'array:allow_search_indexing,show_company_profile',
            ];

            $rules += [
                'role_settings.allow_search_indexing' => ['sometimes', 'boolean'],
                'role_settings.show_company_profile' => ['sometimes', 'boolean'],
            ];
        } elseif ($role === 'admin') {
            $rules['role_settings'] = [
                'sometimes',
                'array:allow_search_indexing',
            ];

            $rules['role_settings.allow_search_indexing'] = [
                'sometimes',
                'boolean',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'role_settings.array' => __('errors.role_settings.array'),
        ];
    }
}

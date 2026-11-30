<?php

namespace App\Http\Requests\Public;

use App\Http\Services\User\UserNotificationCategorySettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserNotificationCategorySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $user = $this->user();

        $allowedCategories = app(UserNotificationCategorySettingService::class)
            ->getDefaultCategories($user->active_role);

        return [
            'categories' => [
                'required',
                'array',
                'min:1',
            ],

            'categories.*' => [
                'required',
                'array:category,enabled',
            ],

            'categories.*.category' => [
                'required',
                'string',
                'distinct:strict',
                Rule::in(array_keys($allowedCategories)),
            ],

            'categories.*.enabled' => [
                'required',
                'boolean',
            ],
        ];
    }
}

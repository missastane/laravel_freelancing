<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserPrivacySettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'role' => $this['role'],

            'shared' => [
                'show_online_status' => (bool) $this['shared']->show_online_status,
                'show_last_seen' => (bool) $this['shared']->show_last_seen,
                'who_can_message' => $this['shared']->who_can_message,
                'allow_attachments' => (bool) $this['shared']->allow_attachments,
                'show_reviews' => (bool) $this['shared']->show_reviews,
            ],

            'role_settings' => [
                'profile_visibility' => $this['role_settings']->profile_visibility,
                'allow_search_indexing' => (bool) $this['role_settings']->allow_search_indexing,
                'show_hourly_rate' => $this['role_settings']->show_hourly_rate,
                'show_availability' => $this['role_settings']->show_availability,
                'show_company_profile' => $this['role_settings']->show_company_profile,
            ],
        ];
    }
}

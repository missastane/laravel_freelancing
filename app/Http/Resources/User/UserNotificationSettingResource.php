<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserNotificationSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'channels' => [
                'in_app' => $this->in_app_enabled,
                'email' => $this->email_enabled,
                'sms' => $this->sms_enabled,
                'push' => $this->push_enabled,
            ],

            'quiet_hours' => [
                'enabled' => $this->quiet_hours_enabled,
                'start' => substr($this->quiet_hours_start, 0, 5),
                'end' => substr($this->quiet_hours_end, 0, 5),
                'timezone' => $this->timezone,
            ],

            'digest' => [
                'enabled' => $this->digest_enabled,
                'cadence' => $this->digest_cadence,
            ],
        ];
    }
}

<?php

namespace App\Http\Services\User;

use App\Models\User\User;
use App\Models\User\UserNotificationSetting;

class UserNotificationSettingService
{
    public function getSettings(User $user): UserNotificationSetting
    {
        return $user->notificationSettings()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'in_app_enabled' => true,
                'email_enabled' => true,
                'sms_enabled' => false,
                'push_enabled' => false,

                'quiet_hours_enabled' => false,
                'quiet_hours_start' => '22:00:00',
                'quiet_hours_end' => '08:00:00',
                'timezone' => 'UTC',

                'digest_enabled' => false,
                'digest_cadence' => 'daily',
            ]
        );
    }

    public function updateSettings(
        User $user,
        array $data
    ): UserNotificationSetting {
        $settings = $this->getSettings($user);

        $settings->update($data);

        return $settings->refresh();
    }
}
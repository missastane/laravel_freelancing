<?php

namespace App\Http\Services\User;

use App\Models\User\User;
use App\Models\User\UserLoginAlertSetting;

class UserLoginAlertSettingService
{
    /**
     * Get user settings.
     */
    public function getSettings(User $user): UserLoginAlertSetting
    {
        return $user->settings()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'login_alerts_email' => true,
                'login_alerts_in_app' => true,
            ]
        );
    }

    /**
     * Update user settings.
     */
    public function updateSettings(User $user, array $data): UserLoginAlertSetting
    {
        $settings = $this->getSettings($user);

        $settings->update($data);

        return $settings->refresh();
    }
}
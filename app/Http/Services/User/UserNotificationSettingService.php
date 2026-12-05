<?php

namespace App\Http\Services\User;

use App\Http\Services\Notification\EmailDigestService;
use App\Models\User\User;
use App\Models\User\UserNotificationSetting;
use Illuminate\Support\Facades\DB;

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
        return DB::transaction(function () use ($user, $data) {
            $settings = $this->getSettings($user);

            // Keep the previous digest configuration.
            $previousDigestEnabled = (bool) $settings->digest_enabled;
            $previousDigestCadence = $settings->digest_cadence;
            $previousTimezone = $settings->timezone;

            $settings->update($data);
            $settings->refresh();

            // Check whether digest-related settings changed.
            $digestSettingsChanged =
                $previousDigestEnabled !== (bool) $settings->digest_enabled ||
                $previousDigestCadence !== $settings->digest_cadence ||
                $previousTimezone !== $settings->timezone;

            if ($digestSettingsChanged) {
                app(EmailDigestService::class)
                    ->reschedulePendingItems($user);
            }

            return $settings;
        });
    }
}

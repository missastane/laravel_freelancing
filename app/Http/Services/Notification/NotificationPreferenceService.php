<?php

namespace App\Http\Services\Notification;

use App\Http\Services\User\UserNotificationCategorySettingService;
use App\Http\Services\User\UserNotificationSettingService;
use App\Models\User\User;
use App\Notifications\Contracts\HasNotificationCategory;
use App\Notifications\Contracts\LoginAlertNotification;
use App\Notifications\Contracts\SecurityCriticalNotification;
use App\Broadcasting\SendWithLimit\EmailChannel as LimitedEmailChannel;
use App\Broadcasting\SendWithLimit\NotificationChannel as LimitedNotificationChannel;
use App\Broadcasting\SendWithLimit\SmsChannel as LimitedSmsChannel;
use App\Broadcasting\SendWithoutLimit\SmsChannel as UnlimitedSmsChannel;
use Illuminate\Notifications\Notification;

class NotificationPreferenceService
{
    public function __construct(
        protected UserNotificationSettingService $settingService,
        protected UserNotificationCategorySettingService $categorySettingService,
    ) {
    }

    public function shouldSend(
        mixed $notifiable,
        Notification $notification,
        string $channel
    ): bool {
        // Security-critical notifications bypass general preferences.
        if ($notification instanceof SecurityCriticalNotification) {
            return true;
        }

        // Login alerts have their own independent preferences.
        if ($notification instanceof LoginAlertNotification) {
            return true;
        }

        // Ordinary notifications must explicitly declare a category.
        if (!$notification instanceof HasNotificationCategory) {
            return false;
        }

        if (!$notifiable instanceof User) {
            return false;
        }

        $channelPreference = $this->getChannelPreference($channel);

        // Unknown channels are denied by default.
        if ($channelPreference === null) {
            return false;
        }

        $settings = $this->settingService->getSettings($notifiable);

        if (!$settings->{$channelPreference}) {
            return false;
        }

        return $this->isCategoryEnabled(
            $notifiable,
            $notification->category()
        );
    }

    protected function getChannelPreference(string $channel): ?string
    {
        return match ($channel) {
            'database',
            LimitedNotificationChannel::class => 'in_app_enabled',

            'mail',
            LimitedEmailChannel::class => 'email_enabled',

            LimitedSmsChannel::class,
            UnlimitedSmsChannel::class => 'sms_enabled',

            default => null,
        };
    }

    protected function isCategoryEnabled(
        User $user,
        string $category
    ): bool {
        $settings = $this->categorySettingService->getSettings($user);

        $categorySetting = collect($settings['categories'])
            ->firstWhere('category', $category);

        return (bool) ($categorySetting['enabled'] ?? false);
    }
}

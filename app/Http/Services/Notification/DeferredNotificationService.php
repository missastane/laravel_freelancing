<?php

namespace App\Http\Services\Notification;

use App\Http\Services\User\UserNotificationSettingService;
use App\Models\User\DeferredNotification;
use App\Models\User\User;
use App\Notifications\Contracts\HasNotificationCategory;
use Illuminate\Notifications\Notification;
use InvalidArgumentException;

class DeferredNotificationService
{
    public function __construct(
        protected UserNotificationSettingService $settingService,
        protected QuietHoursService $quietHoursService,
    ) {
    }

    public function defer(
        User $user,
        Notification $notification,
        string $channel,
        array $data
    ): ?DeferredNotification {
        if (!in_array($channel, [
            DeferredNotification::CHANNEL_EMAIL,
            DeferredNotification::CHANNEL_SMS,
        ], true)) {
            throw new InvalidArgumentException('Invalid deferred notification channel.');
        }

        if (!$notification instanceof HasNotificationCategory) {
            return null;
        }

        // Security notifications must never be deferred.
        $category = $notification->category();

        if ($category === 'security') {
            return null;
        }

        if (empty($data)) {
            return null;
        }

        $settings = $this->settingService->getSettings($user);

        $scheduledAt = $this->quietHoursService
            ->getNextAllowedAt($settings);

        if ($scheduledAt === null) {
            return null;
        }

        return $user->deferredNotifications()->create([
            'notification_type' => get_class($notification),
            'channel' => $channel,
            'category' => $category,
            'data' => $data,
            'scheduled_at' => $scheduledAt,
            'status' => DeferredNotification::STATUS_PENDING,
        ]);
    }
}

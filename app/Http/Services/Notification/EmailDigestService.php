<?php

namespace App\Http\Services\Notification;

use App\Models\User\User;
use App\Models\User\EmailDigestItem;
use App\Http\Services\User\UserNotificationSettingService;
use App\Notifications\Contracts\DigestableNotification;
use App\Notifications\Contracts\HasNotificationCategory;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Notification;
use InvalidArgumentException;

class EmailDigestService
{
    public function __construct(
        protected UserNotificationSettingService $settingService,
    ) {
    }

    /**
     * Store a notification as a digest item.
     */
    public function store(
        User $user,
        Notification $notification
    ): ?EmailDigestItem {
        if (
            !$notification instanceof DigestableNotification ||
            !$notification instanceof HasNotificationCategory
        ) {
            return null;
        }

        $settings = $this->settingService->getSettings($user);

        if (!$settings->digest_enabled) {
            return null;
        }

        $data = $notification->toDigest($user);

        if (
            !isset($data['subject'], $data['message']) ||
            !is_string($data['subject']) ||
            !is_string($data['message'])
        ) {
            throw new InvalidArgumentException(
                'Invalid digest notification payload.'
            );
        }

        return $user->emailDigestItems()->create([
            'notification_type' => get_class($notification),
            'category' => $notification->category(),
            'subject' => $data['subject'],
            'message' => $data['message'],
            'action_url' => $data['action_url'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'scheduled_at' => $this->calculateScheduledAt(
                $settings->digest_cadence,
                $settings->timezone
            ),
        ]);
    }

    /**
     * Reschedule all pending digest items for a user.
     */

    public function reschedulePendingItems(User $user): int
    {
        $settings = $this->settingService->getSettings($user);

        // Digest disabled: make pending items eligible
        // for individual email delivery.
        if (!$settings->digest_enabled) {
            return $user->emailDigestItems()
                ->where('status', EmailDigestItem::STATUS_PENDING)
                ->update(['scheduled_at' => now()]);
        }

        $scheduledAt = $this->calculateScheduledAt(
            $settings->digest_cadence,
            $settings->timezone
        );

        return $user->emailDigestItems()
            ->where('status', EmailDigestItem::STATUS_PENDING)
            ->update(['scheduled_at' => $scheduledAt]);
    }

    /**
     * Calculate the next digest delivery time.
     */
    protected function calculateScheduledAt(
        string $cadence,
        ?string $timezone
    ): CarbonImmutable {
        $timezone = $timezone ?: config('app.timezone', 'UTC');

        $now = CarbonImmutable::now($timezone);

        $scheduledAt = match ($cadence) {
            'daily' => $this->nextDailySchedule($now),
            'weekly' => $this->nextWeeklySchedule($now),
            default => throw new InvalidArgumentException(
                "Unsupported digest cadence: {$cadence}"
            ),
        };

        return $scheduledAt->setTimezone(
            config('app.timezone', 'UTC')
        );
    }

    /**
     * Get the next daily schedule at 08:00.
     */
    protected function nextDailySchedule(
        CarbonImmutable $now
    ): CarbonImmutable {
        $scheduledAt = $now->setTime(8, 0);

        if ($scheduledAt->lessThanOrEqualTo($now)) {
            $scheduledAt = $scheduledAt->addDay();
        }

        return $scheduledAt;
    }

    /**
     * Get the next Saturday schedule at 08:00.
     */
    protected function nextWeeklySchedule(
        CarbonImmutable $now
    ): CarbonImmutable {
        $scheduledAt = $now->startOfDay();

        if ($now->dayOfWeek !== CarbonInterface::SATURDAY) {
            return $now->next(CarbonInterface::SATURDAY)
                ->setTime(8, 0);
        }

        $scheduledAt = $scheduledAt->setTime(8, 0);

        if ($scheduledAt->lessThanOrEqualTo($now)) {
            $scheduledAt = $scheduledAt->addWeek();
        }

        return $scheduledAt;
    }
}

<?php

namespace App\Http\Services\Notification;

use App\Http\Services\Message\MessageService;
use App\Http\Services\Message\Email\EmailService;
use App\Http\Services\Message\SMS\SmsService;
use App\Http\Services\User\UserNotificationCategorySettingService;
use App\Http\Services\User\UserNotificationSettingService;
use App\Models\User\DeferredNotification;
use App\Models\User\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Throwable;

class DeferredNotificationProcessor
{
    public function __construct(
        protected UserNotificationSettingService $settingService,
        protected UserNotificationCategorySettingService $categorySettingService,
        protected EmailService $emailService,
        protected MessageService $messageService,
        protected SmsService $smsService,
        protected QuietHoursService $quietHoursService,
    ) {
    }

    public function processDueItems(int $limit = 100): int
    {
        $userIds = DeferredNotification::query()
            ->whereIn('channel', [
                DeferredNotification::CHANNEL_EMAIL,
                DeferredNotification::CHANNEL_SMS,
            ])
            ->where('status', DeferredNotification::STATUS_PENDING)
            ->where('scheduled_at', '<=', now())
            ->distinct()
            ->orderBy('user_id')
            ->limit($limit)
            ->pluck('user_id');

        $processed = 0;

        foreach ($userIds as $userId) {
            $processed += $this->processUser((int) $userId);
        }

        return $processed;
    }

    protected function processUser(int $userId): int
    {
        return Cache::store('redis')
            ->lock("deferred-notifications:processing:user:{$userId}", 120)
            ->get(function () use ($userId) {
                $user = User::find($userId);

                if (!$user) {
                    return 0;
                }

                $items = $user->deferredNotifications()
                    ->whereIn('channel', [
                        DeferredNotification::CHANNEL_EMAIL,
                        DeferredNotification::CHANNEL_SMS,
                    ])
                    ->where('status', DeferredNotification::STATUS_PENDING)
                    ->where('scheduled_at', '<=', now())
                    ->orderBy('id')
                    ->get();

                if ($items->isEmpty()) {
                    return 0;
                }

                $settings = $this->settingService->getSettings($user);

                // Check delivery channel preferences independently.
                $cancelledItems = $items->filter(
                    fn(DeferredNotification $item) =>
                        ($item->channel === DeferredNotification::CHANNEL_EMAIL
                            && !$settings->email_enabled)
                        ||
                        ($item->channel === DeferredNotification::CHANNEL_SMS
                            && !$settings->sms_enabled)
                )->values();

                if ($cancelledItems->isNotEmpty()) {
                    $this->markItems(
                        $cancelledItems,
                        DeferredNotification::STATUS_CANCELLED
                    );
                }

                $remainingItems = $items->diff($cancelledItems)->values();

                if ($remainingItems->isEmpty()) {
                    return $items->count();
                }

                // Recheck notification categories.
                $categorySettings = $this->categorySettingService
                    ->getSettings($user);

                $enabledCategories = collect($categorySettings['categories'])
                    ->filter(fn($category) => $category['enabled'])
                    ->pluck('category')
                    ->all();

                $eligibleItems = $remainingItems->filter(
                    fn(DeferredNotification $item) =>
                        in_array($item->category, $enabledCategories, true)
                )->values();

                $disabledCategoryItems = $remainingItems
                    ->diff($eligibleItems);

                if ($disabledCategoryItems->isNotEmpty()) {
                    $this->markItems(
                        $disabledCategoryItems,
                        DeferredNotification::STATUS_CANCELLED
                    );
                }

                if ($eligibleItems->isEmpty()) {
                    return $items->count();
                }

                // Recheck quiet hours using current user settings.
                $nextAllowedAt = $this->quietHoursService
                    ->getNextAllowedAt($settings);

                if ($nextAllowedAt !== null) {
                    $this->rescheduleItems(
                        $eligibleItems,
                        $nextAllowedAt
                    );

                    return $items->count();
                }

                foreach ($eligibleItems as $item) {
                    if ($item->channel === DeferredNotification::CHANNEL_EMAIL) {
                        $this->sendEmail($user, $item);
                    } elseif ($item->channel === DeferredNotification::CHANNEL_SMS) {
                        $this->sendSms($user, $item);
                    }
                }

                return $items->count();
            }) ?: 0;
    }

    protected function sendEmail(
        User $user,
        DeferredNotification $item
    ): void {
        try {
            $subscriptionService = app()->makeWith(
                SubscriptionUsageManagerService::class,
                ['user' => $user]
            );

            if (!$subscriptionService->canUse('email')) {
                $this->markItems(
                    collect([$item]),
                    DeferredNotification::STATUS_CANCELLED
                );

                return;
            }

            $data = $item->data;

            $locale = $user->locale ?: config('app.locale');

            $this->emailService->setTo($user->email);
            $this->emailService->setLocale($locale);
            $this->emailService->setSubject($data['subject']);
            $this->emailService->setDetails([
                'user' => $user,
                'lines' => $data['lines'],
                'userLocale' => $locale,
            ]);
            $this->emailService->setView('emails.notifications.deferred');

            $this->emailService->fire();

            $subscriptionService->increamentUsage('email');

            $this->markItems(
                collect([$item]),
                DeferredNotification::STATUS_SENT
            );
        } catch (Throwable $e) {
            Log::error('Deferred email sending failed.', [
                'user_id' => $user->id,
                'item_id' => $item->id,
                'exception' => $e->getMessage(),
            ]);

            $this->markItems(
                collect([$item]),
                DeferredNotification::STATUS_FAILED
            );
        }
    }

    protected function sendSms(
        User $user,
        DeferredNotification $item
    ): void {
        try {
            $data = $item->data;

            if (
                !isset($data['message']) ||
                !is_string($data['message']) ||
                $data['message'] === ''
            ) {
                throw new \InvalidArgumentException(
                    'Invalid deferred SMS payload.'
                );
            }

            if (empty($user->mobile)) {
                $this->markItems(
                    collect([$item]),
                    DeferredNotification::STATUS_CANCELLED
                );

                return;
            }

            $quotaLimited = $data['quota_limited'] ?? true;

            if (!is_bool($quotaLimited)) {
                throw new \InvalidArgumentException(
                    'Invalid deferred SMS quota configuration.'
                );
            }

            if ($quotaLimited) {
                $subscriptionService = app()->makeWith(
                    SubscriptionUsageManagerService::class,
                    ['user' => $user]
                );

                if (!$subscriptionService->canUse('sms')) {
                    $this->markItems(
                        collect([$item]),
                        DeferredNotification::STATUS_CANCELLED
                    );

                    return;
                }
            }

            $this->smsService->setFrom(Config::get('sms.otp_from'));
            $this->smsService->setTo(['0' . $user->mobile]);
            $this->smsService->setText($data['message']);
            $this->smsService->setIsFlash(true);

            $this->messageService->send();

            if ($quotaLimited) {
                $subscriptionService->increamentUsage('sms');
            }

            $this->markItems(
                collect([$item]),
                DeferredNotification::STATUS_SENT
            );
        } catch (Throwable $e) {
            Log::error('Deferred SMS sending failed.', [
                'user_id' => $user->id,
                'item_id' => $item->id,
                'exception' => $e->getMessage(),
            ]);

            $this->markItems(
                collect([$item]),
                DeferredNotification::STATUS_FAILED
            );
        }
    }

    protected function markItems(Collection $items, int $status): void
    {
        DeferredNotification::query()
            ->whereIn('id', $items->pluck('id'))
            ->where('status', DeferredNotification::STATUS_PENDING)
            ->update([
                'status' => $status,
                'sent_at' => $status === DeferredNotification::STATUS_SENT
                    ? now()
                    : null,
            ]);
    }

    protected function rescheduleItems(
        Collection $items,
        CarbonInterface $scheduledAt
    ): void {
        DeferredNotification::query()
            ->whereIn('id', $items->pluck('id'))
            ->where('status', DeferredNotification::STATUS_PENDING)
            ->update([
                'scheduled_at' => $scheduledAt,
            ]);
    }
}

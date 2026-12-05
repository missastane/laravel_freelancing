<?php

namespace App\Http\Services\Notification;

use App\Http\Services\Message\Email\EmailService;
use App\Http\Services\User\UserNotificationCategorySettingService;
use App\Http\Services\User\UserNotificationSettingService;
use App\Models\User\EmailDigestItem;
use App\Models\User\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class EmailDigestProcessor
{
    public function __construct(
        protected UserNotificationSettingService $settingService,
        protected UserNotificationCategorySettingService $categorySettingService,
        protected EmailService $emailService,
        protected QuietHoursService $quietHoursService,
    ) {
    }

    public function processDueItems(int $limit = 100): int
    {
        $userIds = EmailDigestItem::query()
            ->where('status', EmailDigestItem::STATUS_PENDING)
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
            ->lock("email-digest:processing:user:{$userId}", 120)
            ->get(function () use ($userId) {
                $user = User::find($userId);

                if (!$user) {
                    return 0;
                }

                $items = $user->emailDigestItems()
                    ->where('status', EmailDigestItem::STATUS_PENDING)
                    ->where('scheduled_at', '<=', now())
                    ->orderBy('id')
                    ->get();

                if ($items->isEmpty()) {
                    return 0;
                }

                $settings = $this->settingService->getSettings($user);

                if (!$settings->email_enabled) {
                    $this->markItems($items, EmailDigestItem::STATUS_CANCELLED);

                    return $items->count();
                }

                $categorySettings = $this->categorySettingService
                    ->getSettings($user);

                $enabledCategories = collect($categorySettings['categories'])
                    ->filter(fn($category) => $category['enabled'])
                    ->pluck('category')
                    ->all();

                $eligibleItems = $items->filter(
                    fn(EmailDigestItem $item) =>
                        in_array($item->category, $enabledCategories, true)
                )->values();

                $cancelledItems = $items->diff($eligibleItems);

                if ($cancelledItems->isNotEmpty()) {
                    $this->markItems(
                        $cancelledItems,
                        EmailDigestItem::STATUS_CANCELLED
                    );
                }

                if ($eligibleItems->isEmpty()) {
                    return $items->count();
                }

                // Check quiet hours before sending any email.
                $nextAllowedAt = $this->quietHoursService
                    ->getNextAllowedEmailAt($settings);

                if ($nextAllowedAt !== null) {
                    $this->rescheduleItems($eligibleItems, $nextAllowedAt);

                    return $items->count();
                }

                if ($settings->digest_enabled) {
                    $this->sendDigest($user, $eligibleItems);
                } else {
                    $this->sendIndividually($user, $eligibleItems);
                }

                return $items->count();
            }) ?: 0;
    }

    protected function sendDigest(User $user, Collection $items): void
    {
        $locale = $user->locale ?: config('app.locale');

        try {
            $this->emailService->setTo($user->email);
            $this->emailService->setLocale($locale);
            $this->emailService->setTranslatedSubject(
                'emails.notifications.digest.subject',
                ['count' => $items->count()]
            );
            $this->emailService->setDetails([
                'user' => $user,
                'items' => $items,
                'locale' => $locale,
            ]);
            $this->emailService->setView('emails.notifications.digest');

            $this->emailService->fire();

            $this->markItems($items, EmailDigestItem::STATUS_SENT);
        } catch (Throwable $e) {
            Log::error('Email digest sending failed.', [
                'user_id' => $user->id,
                'item_ids' => $items->modelKeys(),
                'exception' => $e->getMessage(),
            ]);

            $this->markItems($items, EmailDigestItem::STATUS_FAILED);
        }
    }

    protected function sendIndividually(User $user, Collection $items): void
    {
        $locale = $user->locale ?: config('app.locale');

        foreach ($items as $item) {
            try {
                $this->emailService->setTo($user->email);
                $this->emailService->setLocale($locale);
                $this->emailService->setSubject($item->subject);
                $this->emailService->setDetails([
                    'user' => $user,
                    'item' => $item,
                    'locale' => $locale,
                ]);
                $this->emailService->setView('emails.notifications.single');

                $this->emailService->fire();

                $this->markItems(
                    collect([$item]),
                    EmailDigestItem::STATUS_SENT
                );
            } catch (Throwable $e) {
                Log::error('Individual digest item sending failed.', [
                    'user_id' => $user->id,
                    'item_id' => $item->id,
                    'exception' => $e->getMessage(),
                ]);

                $this->markItems(
                    collect([$item]),
                    EmailDigestItem::STATUS_FAILED
                );
            }
        }
    }

    protected function markItems(Collection $items, int $status): void
    {
        EmailDigestItem::query()
            ->whereIn('id', $items->pluck('id'))
            ->where('status', EmailDigestItem::STATUS_PENDING)
            ->update([
                'status' => $status,
                'sent_at' => $status === EmailDigestItem::STATUS_SENT
                    ? now()
                    : null,
            ]);
    }

    protected function rescheduleItems(
        Collection $items,
        CarbonInterface $scheduledAt
    ): void {
        EmailDigestItem::query()
            ->whereIn('id', $items->pluck('id'))
            ->where('status', EmailDigestItem::STATUS_PENDING)
            ->update([
                'scheduled_at' => $scheduledAt,
            ]);
    }
}
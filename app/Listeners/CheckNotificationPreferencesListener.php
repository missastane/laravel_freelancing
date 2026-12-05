<?php

namespace App\Listeners;

use App\Http\Services\Notification\NotificationPreferenceService;
use Illuminate\Notifications\Events\NotificationSending;

class CheckNotificationPreferencesListener
{
    public function __construct(
        protected NotificationPreferenceService $preferenceService
    ) {
    }

    public function handle(NotificationSending $event): bool
    {
        return $this->preferenceService->shouldSend(
            $event->notifiable,
            $event->notification,
            $event->channel
        );
    }
}
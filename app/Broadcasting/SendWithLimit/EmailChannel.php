<?php

namespace App\Broadcasting\SendWithLimit;

use App\Http\Services\Message\Email\EmailService;
use App\Http\Services\Notification\EmailDigestService;
use App\Http\Services\Notification\SubscriptionUsageManagerService;
use App\Models\User\User;
use App\Notifications\Contracts\DigestableNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class EmailChannel
{
    public function __construct(
        protected SubscriptionUsageManagerService $service,
        protected EmailDigestService $digestService,
        protected EmailService $emailService,
    ) {
    }

    public function send($notifiable, Notification $notification)
    {
        if (
            $notifiable instanceof User &&
            $notification instanceof DigestableNotification
        ) {
            $digestItem = $this->digestService->store(
                $notifiable,
                $notification
            );

            if ($digestItem) {
                return;
            }
        }

        if (!$this->service->canUse('email')) {
            return;
        }

        if (!method_exists($notification, 'toMail')) {
            return;
        }

        $mailMessage = $notification->toMail($notifiable);

        if (!$mailMessage instanceof MailMessage) {
            return;
        }

        try {
            $this->emailService->setTo($notifiable->email);
            $this->emailService->setLocale(
                $notifiable instanceof User
                ? $notifiable->locale
                : config('app.locale')
            );
            $this->emailService->setMailMessage($mailMessage);

            $this->emailService->fire();

            $this->service->increamentUsage('email');
        } catch (\Throwable $e) {
            Log::error('EmailChannel error: ' . $e->getMessage());
        }
    }
}
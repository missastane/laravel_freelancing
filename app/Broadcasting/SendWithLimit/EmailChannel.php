<?php

namespace App\Broadcasting\SendWithLimit;

use App\Http\Services\Message\Email\EmailService;
use App\Http\Services\Notification\DeferredNotificationService;
use App\Http\Services\Notification\EmailDigestService;
use App\Http\Services\Notification\MailMessageSerializer;
use App\Http\Services\Notification\SubscriptionUsageManagerService;
use App\Models\User\User;
use App\Notifications\Contracts\DigestableNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class EmailChannel
{
    public function __construct(
        protected EmailDigestService $digestService,
        protected DeferredNotificationService $deferredService,
        protected MailMessageSerializer $mailMessageSerializer,
        protected EmailService $emailService,
    ) {
    }

    public function send($notifiable, Notification $notification)
    {
        // Digest has priority over individual deferred delivery.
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

        if (!method_exists($notification, 'toMail')) {
            return;
        }

        $mailMessage = $notification->toMail($notifiable);

        if (!$mailMessage instanceof MailMessage) {
            return;
        }

        try {
            // Defer ordinary user emails during quiet hours.
            if ($notifiable instanceof User) {
                $data = $this->mailMessageSerializer->serialize(
                    $mailMessage
                );

                $deferred = $this->deferredService->defer(
                    $notifiable,
                    $notification,
                    'email',
                    $data
                );

                if ($deferred) {
                    return;
                }
            }

            // Check quota only when the email is actually going to be sent.
            $usageService = app()->makeWith(
                SubscriptionUsageManagerService::class,
                ['user' => $notifiable]
            );

            if (!$usageService->canUse('email')) {
                return;
            }

            $this->emailService->setTo($notifiable->email);

            $this->emailService->setLocale(
                $notifiable instanceof User
                ? $notifiable->locale
                : config('app.locale')
            );

            $this->emailService->setMailMessage($mailMessage);

            $this->emailService->fire();

            $usageService->increamentUsage('email');
        } catch (\Throwable $e) {
            Log::error('EmailChannel error: ' . $e->getMessage());
        }
    }
}

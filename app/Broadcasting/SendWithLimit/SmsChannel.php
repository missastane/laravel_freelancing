<?php

namespace App\Broadcasting\SendWithLimit;

use App\Http\Services\Message\MessageService;
use App\Http\Services\Message\SMS\SmsService;
use App\Http\Services\Notification\DeferredNotificationService;
use App\Http\Services\Notification\SubscriptionUsageManagerService;
use App\Models\User\DeferredNotification;
use App\Models\User\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class SmsChannel
{
    public function __construct(
        protected DeferredNotificationService $deferredService,
        protected MessageService $messageService,
        protected SmsService $smsService
    ) {
    }

    public function send($notifiable, Notification $notification)
    {
        if (!$notifiable instanceof User) {
            return;
        }

        if (!method_exists($notification, 'toSms')) {
            return;
        }

        $message = $notification->toSms($notifiable);

        if (!$message || !is_string($message)) {
            return;
        }

        try {
            $deferred = $this->deferredService->defer(
                $notifiable,
                $notification,
                DeferredNotification::CHANNEL_SMS,
                [
                    'message' => $message,
                    'quota_limited' => true,
                ]
            );

            if ($deferred) {
                return;
            }

            $subscriptionService = app()->makeWith(
                SubscriptionUsageManagerService::class,
                ['user' => $notifiable]
            );

            if (!$subscriptionService->canUse('sms')) {
                return;
            }

            if (empty($notifiable->mobile)) {
                return;
            }

            $this->smsService->setFrom(Config::get('sms.otp_from'));
            $this->smsService->setTo(['0' . $notifiable->mobile]);
            $this->smsService->setText($message);
            $this->smsService->setIsFlash(true);

            $this->messageService->send();

            $subscriptionService->increamentUsage('sms');
        } catch (\Throwable $e) {
            Log::error('SmsChannel error: ' . $e->getMessage(), [
                'user_id' => $notifiable->id,
                'notification' => get_class($notification),
            ]);
        }
    }
}

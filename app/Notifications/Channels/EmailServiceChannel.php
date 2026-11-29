<?php

namespace App\Notifications\Channels;

use App\Http\Services\Message\Email\EmailService;
use Illuminate\Notifications\Notification;

class EmailServiceChannel
{
    public function send(
        object $notifiable,
        Notification $notification
    ): void {
        $details = $notification->toEmailService($notifiable);

        $emailService = app(EmailService::class);

        $emailService->setTo($notifiable->email);
        $emailService->setLocale($details['locale']);

        $emailService->setTranslatedSubject(
            $details['subject'],
            $details['subject_replacements'] ?? []
        );

        $emailService->setView($details['view']);
        $emailService->setDetails($details['details']);

        $emailService->fire();
    }
}
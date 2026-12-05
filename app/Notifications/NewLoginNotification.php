<?php

namespace App\Notifications;

use App\Notifications\Channels\EmailServiceChannel;
use App\Notifications\Contracts\LoginAlertNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewLoginNotification extends Notification implements ShouldQueue, LoginAlertNotification
{
    use Queueable;

    public function __construct(
        public array $details
    ) {
    }

    /**
     * Determine notification delivery channels.
     */
    public function via(object $notifiable): array
    {
        $settings = $notifiable->settings;

        $channels = [];

        if ($settings?->login_alerts_email ?? true) {
            $channels[] = EmailServiceChannel::class;
        }

        if ($settings?->login_alerts_in_app ?? true) {
            $channels[] = 'database';
        }

        return $channels;
    }

    /**
     * Prepare email content for EmailServiceChannel.
     */
    public function toEmailService(object $notifiable): array
    {
        $locale = $notifiable->locale ?? config('app.locale');

        return [
            'locale' => $locale,
            'subject' => 'emails.security.new_login.subject',
            'subject_replacements' => [
                'name' => $notifiable->user_name,
            ],
            'view' => 'emails.security.new-login',
            'details' => [
                'locale' => $locale,
                'name' => $notifiable->user_name,
                'logged_in_at' => now()
                    ->locale($locale)
                    ->translatedFormat('Y/m/d H:i'),
                'ip_address' => $this->details['ip_address'] ?? null,
                'device' => $this->details['user_agent'] ?? null,
                'client_type' => $this->details['client_type'] ?? 'web',
            ],
        ];
    }

    /**
     * Prepare database notification content.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'new_login',
            'ip_address' => $this->details['ip_address'] ?? null,
            'device' => $this->details['user_agent'] ?? null,
            'client_type' => $this->details['client_type'] ?? 'web',
            'logged_in_at' => now()->toISOString(),
        ];
    }
}
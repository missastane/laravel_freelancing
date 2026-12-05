<?php

namespace App\Notifications;

use App\Models\User\User;
use App\Notifications\Contracts\HasNotificationCategory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewWithDrawalRequestNot extends Notification implements ShouldQueue, HasNotificationCategory
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public User $user)
    {
        //
    }

    public function category(): string
    {
        return 'payments';
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        date_default_timezone_set('Asia/Tehran');
        return [
            'message' => "کاربری با نام {$this->user->user_name} درخواست برداشت از کیف پول به شماره حساب نموده است",
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }
}

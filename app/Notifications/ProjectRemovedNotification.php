<?php

namespace App\Notifications;

use App\Models\Market\Project;
use App\Notifications\Contracts\HasNotificationCategory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ProjectRemovedNotification extends Notification implements ShouldQueue, HasNotificationCategory
{
    use Queueable;

    public function __construct(
        protected Project $project,
        protected bool $isAdmin
    ) {}

    public function category(): string
    {
        return 'proposal_status';
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $key = $this->isAdmin
            ? 'notifications.project_removed.freelancer_by_admin'
            : 'notifications.project_removed.freelancer_by_employer';

        return [
            'message' => __($key, [
                'title' => $this->project->title,
            ]),
            'created_at' => now(),
        ];
    }
}
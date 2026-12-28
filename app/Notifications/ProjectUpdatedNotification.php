<?php

namespace App\Notifications;

use App\Models\Market\Project;
use App\Notifications\Contracts\HasNotificationCategory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ProjectUpdatedNotification extends Notification implements ShouldQueue, HasNotificationCategory
{
    use Queueable;

    protected Project $project;
    protected bool $isScopeChanged;

    public function __construct(Project $project, bool $isScopeChanged)
    {
        $this->project = $project;
        $this->isScopeChanged = $isScopeChanged;
    }

    public function category(): string
    {
        return 'proposal_status';
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $translationKey = $this->isScopeChanged
            ? 'notifications.project_updated.scope_changed'
            : 'notifications.project_updated.regular';

        return [
            'message' => __($translationKey, [
                'project' => $this->project->title,
            ]),
            'created_at' => now(),
        ];
    }
}
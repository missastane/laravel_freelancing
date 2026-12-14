<?php

namespace App\Http\Services\User;

use App\Models\User\ActivityLog;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogger
{
    public function log(
        User $user,
        string $eventKey,
        string $category,
        string $severity = 'info',
        ?string $contextRole = null,
        ?Model $subject = null,
        array $metadata = [],
        ?Request $request = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): ActivityLog {
        $request ??= request();

        $ipAddress ??= $request->ip();
        $userAgent ??= $request->userAgent();

        $subject ??= $user;

        return $user->activityLogs()->create([
            'event_key' => $eventKey,
            'category' => $category,
            'severity' => $severity,
            'context_role' => $contextRole ?? $user->active_role,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'metadata' => empty($metadata) ? null : $metadata,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}

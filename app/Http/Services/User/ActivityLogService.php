<?php

namespace App\Http\Services\User;

use App\Models\User\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ActivityLogService
{
    public function getUserActivityLogs(
        User $user,
        array $filters = []
    ): LengthAwarePaginator {
        return $user->activityLogs()
            ->applyFilters($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);
    }
}
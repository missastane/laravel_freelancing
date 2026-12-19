<?php

namespace App\Policies;

use App\Models\User\User;

class UserPolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct()
    {
        //
    }

    public function assignRole(User $authUser, User $targetUser, string $role): bool
    {
        return $targetUser->user_type === 2;
    }

    public function showUser(?User $authUser, User $user, string $role): bool
    {
        if ($user->hasRole('admin') || !$user->hasRole($role)) {
            return false;
        }

        $privacySettings = $user->rolePrivacySettings()
            ->where('role', $role)
            ->first();

        if (!$privacySettings) {
            return false;
        }

        return match ($privacySettings->profile_visibility) {
            'public' => true,
            'platform' => $authUser !== null,
            'private' => $authUser?->id === $user->id,
            default => false,
        };
    }
}

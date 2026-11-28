<?php

namespace App\Http\Services\Auth;

use App\Models\User\AuthSession;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Collection;

class AuthSessionService
{
    public function __construct(
        private RefreshTokenService $refreshTokenService
    ) {
    }

    /**
     * Get paginated active sessions belonging to the user.
     */
    public function getActiveSessions(
        User $user,
        int $currentSessionId,
        int $perPage = 10
    ) {
        $sessions = AuthSession::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $sessions->getCollection()->each(
            function (AuthSession $session) use ($currentSessionId) {
                $session->setAttribute(
                    'is_current',
                    (int) $session->id === $currentSessionId
                );
            }
        );

        return $sessions;
    }

    /**
     * Get the current authentication session.
     */
    public function getCurrentSession(
        User $user,
        int $currentSessionId
    ): ?AuthSession {
        return AuthSession::query()
            ->whereKey($currentSessionId)
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Revoke a specific session belonging to the user.
     */
    public function revokeSession(
        User $user,
        int $sessionId
    ): bool {
        $session = AuthSession::query()
            ->whereKey($sessionId)
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->first();

        if (!$session) {
            return false;
        }

        $this->refreshTokenService->revokeSession($session);

        return true;
    }

    /**
     * Revoke all active sessions except the current one.
     */
    public function revokeOtherSessions(
        User $user,
        int $currentSessionId
    ): int {
        $sessions = AuthSession::query()
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->get();

        foreach ($sessions as $session) {
            $this->refreshTokenService->revokeSession($session);
        }

        return $sessions->count();
    }
}
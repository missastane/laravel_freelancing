<?php

namespace App\Http\Middleware;

use App\Models\User\AuthSession;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthenticateWithActiveSession extends Authenticate
{
    public function handle(
        $request,
        Closure $next,
        ...$guards
    ): Response {
        // Perform Laravel's original authentication.
        $this->authenticate($request, $guards);

        // Retrieve the authenticated user.
        $user = $request->user();

        // Retrieve the session ID from JWT payload.
        $sessionId = JWTAuth::parseToken()
            ->getPayload()
            ->get('sid');

        if (!$sessionId) {
            return ApiResponse::error(
                __('errors.auth_session_invalid'),
                401,
                'AUTH_SESSION_INVALID'
            );
        }

        // Verify that the session belongs to the user
        // and is still active.
        $sessionIsActive = AuthSession::query()
            ->whereKey($sessionId)
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->exists();

        if (!$sessionIsActive) {
            return ApiResponse::error(
                __('errors.auth_session_expired_or_revoked'),
                401,
                'AUTH_SESSION_INACTIVE'
            );
        }

        return $next($request);
    }
}

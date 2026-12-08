<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Services\Auth\TrustedDeviceService;
use App\Support\CsrfToken;

trait HandlesAuthResponse
{
    protected function authenticatedResponse(
        array $responseData,
        string $message,
        $code,
        string $clientType = 'web',
        bool $rememberMe = false,
        ?string $trustedDeviceToken = null
    ) {
        // Mobile clients receive the refresh token in JSON.
        if ($clientType === 'mobile') {
            return $this->success(
                $responseData,
                $message,
                $code
            );
        }

        // Web clients receive the refresh token through an HttpOnly cookie.
        $refreshToken = $responseData['refresh_token'];
        unset($responseData['refresh_token']);

        $response = $this->success(
            $responseData,
            $message,
            $code
        );

        $cookieMinutes = $rememberMe
            ? 30 * 24 * 60
            : null;

        $csrfToken = app(CsrfToken::class)->generate();

        $refreshCookie = cookie(
            'refresh_token',
            $refreshToken,
            $cookieMinutes,
            '/',
            null,
            (bool) config('session.secure'),
            true,
            false,
            config('session.same_site', 'lax')
        );

        $csrfCookie = cookie(
            'XSRF-TOKEN',
            $csrfToken,
            $cookieMinutes,
            '/',
            null,
            (bool) config('session.secure'),
            false,
            false,
            config('session.same_site', 'lax')
        );

        if ($trustedDeviceToken) {
            $trustedDeviceCookie = cookie(
                'trusted_device',
                $trustedDeviceToken,
                TrustedDeviceService::TRUST_DURATION_DAYS * 24 * 60,
                '/',
                null,
                (bool) config('session.secure'),
                true,
                false,
                config('session.same_site', 'lax')
            );

            $response = $response->withCookie($trustedDeviceCookie);
        }

        return $response
            ->withCookie($refreshCookie)
            ->withCookie($csrfCookie);
    }
}

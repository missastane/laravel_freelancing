<?php

namespace App\Http\Services\Auth;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class OAuthMobileHandoffService
{
    private const CODE_TTL = 120;

    /**
     * Create a one-time handoff code.
     */
    public function create(
        array $result,
        string $codeChallenge
    ): string {
        if (!$this->isValidCodeChallenge($codeChallenge)) {
            throw new InvalidArgumentException(
                'Invalid OAuth code challenge.'
            );
        }

        $code = $this->generateCode();

        $cache = Cache::store('redis');

        $cache->put(
            $this->cacheKey($code),
            [
                'code_challenge' => $codeChallenge,
                'result' => $result,
            ],
            self::CODE_TTL
        );

        return $code;
    }

    /**
     * Consume a handoff code using its PKCE verifier.
     */
    public function consume(
        string $code,
        string $codeVerifier
    ): ?array {
        if (
            blank($code) ||
            !$this->isValidCodeVerifier($codeVerifier)
        ) {
            return null;
        }

        $cache = Cache::store('redis');
        $key = $this->cacheKey($code);

        try {
            return $cache->lock("{$key}:lock", 5)->block(
                3,
                function () use (
                    $cache,
                    $key,
                    $codeVerifier
                ): ?array {
                    $storedData = $cache->get($key);

                    if (!is_array($storedData)) {
                        return null;
                    }

                    $codeChallenge = $storedData['code_challenge'] ?? null;

                    if (
                        !is_string($codeChallenge) ||
                        !hash_equals(
                            $codeChallenge,
                            $this->generateCodeChallenge($codeVerifier)
                        )
                    ) {
                        return null;
                    }

                    $result = $storedData['result'] ?? null;

                    if (!is_array($result)) {
                        $cache->forget($key);

                        return null;
                    }

                    // A valid code can only be consumed once.
                    $cache->forget($key);

                    return $result;
                }
            );
        } catch (LockTimeoutException) {
            return null;
        }
    }

    private function generateCode(): string
    {
        return $this->base64UrlEncode(random_bytes(32));
    }

    private function generateCodeChallenge(
        string $codeVerifier
    ): string {
        return $this->base64UrlEncode(
            hash('sha256', $codeVerifier, true)
        );
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(
            strtr(base64_encode($value), '+/', '-_'),
            '='
        );
    }

    private function isValidCodeChallenge(string $value): bool
    {
        // SHA-256 base64url challenge without padding = 43 chars.
        return (bool) preg_match('/\A[A-Za-z0-9_-]{43}\z/', $value);
    }

    private function isValidCodeVerifier(string $value): bool
    {
        // RFC 7636: 43 to 128 unreserved characters.
        return (bool) preg_match(
            '/\A[A-Za-z0-9._~-]{43,128}\z/',
            $value
        );
    }

    private function cacheKey(string $code): string
    {
        return 'oauth:mobile:handoff:' . hash('sha256', $code);
    }
}

<?php

namespace App\Http\Services\Auth;

use App\Http\Services\User\SocialAccountService;
use App\Models\User\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Throwable;

class OAuthService
{
    public function __construct(
        private SocialAccountService $socialAccountService
    ) {
    }
    private const STATE_TTL = 300;

    private function isValidCodeChallenge(?string $value): bool
    {
        return is_string($value)
            && (bool) preg_match('/\A[A-Za-z0-9_-]{43}\z/', $value);
    }

    public function redirect(
        string $provider,
        string $clientType,
        ?string $codeChallenge = null
    ): array {
        if (!in_array($clientType, ['web', 'mobile'], true)) {
            throw new InvalidArgumentException('Invalid OAuth client type.');
        }

        if (!$this->isValidCodeChallenge($codeChallenge)) {
            throw new InvalidArgumentException(
                'Invalid OAuth code challenge.'
            );
        }

        $state = rtrim(
            strtr(base64_encode(random_bytes(32)), '+/', '-_'),
            '='
        );

        $cache = Cache::store('redis');
        $key = $this->stateCacheKey($provider, $state);

        $cache->put($key, [
            'client_type' => $clientType,
            'code_challenge' => $codeChallenge,
        ], self::STATE_TTL);

        try {
            $url = Socialite::driver($provider)
                ->stateless()
                ->with(['state' => $state])
                ->redirect()
                ->getTargetUrl();

            return [
                'url' => $url,
                'state' => $state,
                'cookie_name' => $this->cookieName($provider, $state),
            ];
        } catch (Throwable $exception) {
            $cache->forget($key);

            throw $exception;
        }
    }

    public function validateState(
        string $provider,
        ?string $returnedState,
        ?string $cookieState
    ): ?array {
        if (blank($returnedState)) {
            return null;
        }

        $cache = Cache::store('redis');
        $key = $this->stateCacheKey($provider, $returnedState);

        try {
            return $cache->lock("{$key}:lock", 5)->block(
                3,
                function () use ($cache, $key, $cookieState, $returnedState): ?array {
                    $data = $cache->get($key);

                    if (!is_array($data)) {
                        return null;
                    }

                    $clientType = $data['client_type'] ?? null;

                    if (!in_array($clientType, ['web', 'mobile'], true)) {
                        return null;
                    }

                    if (
                        !$this->isValidCodeChallenge(
                            $data['code_challenge'] ?? null
                        )
                    ) {
                        return null;
                    }

                    if (
                        $clientType === 'web' &&
                        (
                            blank($cookieState) ||
                            !hash_equals($cookieState, $returnedState)
                        )
                    ) {
                        return null;
                    }

                    $cache->forget($key);

                    return $data;
                }
            );
        } catch (LockTimeoutException) {
            return null;
        }
    }

    public function cookieName(string $provider, string $state): string
    {
        return 'oauth_state_'
            . $provider . '_'
            . substr(hash('sha256', $state), 0, 16);
    }

    private function stateCacheKey(
        string $provider,
        string $state
    ): string {
        return 'oauth:states:'
            . $provider . ':'
            . hash('sha256', $state);
    }

    public function getProviderUser(string $provider): SocialiteUser
    {
        return Socialite::driver($provider)
            ->stateless()
            ->user();
    }

    public function callback(
        string $provider,
        ?string $returnedState,
        ?string $cookieState,
        ?string $providerError
    ): array {
        $stateData = $this->validateState(
            $provider,
            $returnedState,
            $cookieState
        );

        if (!$stateData) {
            return [
                'status' => false,
                'message' => __('errors.oauth_invalid_state'),
                'code' => 400,
            ];
        }

        $clientType = $stateData['client_type'] ?? null;

        if (!in_array($clientType, ['web', 'mobile'], true)) {
            return [
                'status' => false,
                'message' => __('errors.oauth_invalid_state'),
                'code' => 400,
            ];
        }

        $codeChallenge = $stateData['code_challenge'] ?? null;

        if (
            !$this->isValidCodeChallenge(
                $stateData['code_challenge'] ?? null
            )
        ) {
            return [
                'status' => false,
                'message' => __('errors.oauth_invalid_state'),
                'code' => 400,
            ];
        }

        if (filled($providerError)) {
            return [
                'status' => false,
                'message' => __('errors.oauth_access_denied'),
                'code' => 400,
            ];
        }

        try {
            $providerUser = $this->getProviderUser($provider);

            $rawData = $providerUser->getRaw();
            $providerUserId = $providerUser->getId();
            $email = strtolower(trim($providerUser->getEmail() ?? ''));

            $emailVerified = (bool) ($rawData['verified_email'] ?? false);

            if (
                blank($providerUserId) ||
                blank($email) ||
                !$emailVerified
            ) {
                return [
                    'status' => false,
                    'message' => __('errors.oauth_invalid_user_data'),
                    'code' => 422,
                ];
            }

            // Check whether this Google account is already connected.
            $socialAccount = $this->socialAccountService
                ->findByProviderIdentity($provider, $providerUserId);

            $existingUser = $socialAccount?->user;

            // If not connected, check whether the verified email
            // belongs to an existing user.
            if (!$existingUser) {
                $existingUser = User::query()
                    ->where('email', $email)
                    ->first();
            }

            if ($existingUser) {
                // Mark the user's email as verified if necessary.
                if (!$existingUser->email_verified_at) {
                    $existingUser->forceFill([
                        'email_verified_at' => now(),
                    ])->save();
                }

                // Automatically connect the Google account
                // if it has not been connected before.
                if (!$socialAccount) {
                    $this->socialAccountService->connect(
                        $existingUser,
                        [
                            'provider' => $provider,
                            'provider_user_id' => $providerUserId,
                            'provider_email' => $email,
                            'provider_name' => $providerUser->getName(),
                            'avatar' => $providerUser->getAvatar(),
                        ]
                    );
                }

                return [
                    'status' => true,
                    'data' => [
                        'next_step' => 'existing_account',
                        'user' => $existingUser,
                        'client_type' => $clientType,
                        'code_challenge' => $codeChallenge,
                    ],
                    'code' => 200,
                ];
            }

            // A new user must complete registration by selecting a role.
            $registrationToken = $this->createRegistrationToken([
                'provider' => $provider,
                'provider_user_id' => $providerUserId,
                'email' => $email,
                'name' => $providerUser->getName(),
                'avatar' => $providerUser->getAvatar(),
                'email_verified' => true,
                'client_type' => $clientType,
            ]);

            return [
                'status' => true,
                'data' => [
                    'next_step' => 'complete_registration',
                    'registration_token' => $registrationToken,
                    'expires_in' => 600,
                    'client_type' => $clientType,
                    'code_challenge' => $codeChallenge,
                ],
                'code' => 200,
            ];

        } catch (Throwable $exception) {
            report($exception);

            return [
                'status' => false,
                'message' => __('errors.oauth_failed'),
                'code' => 401,
            ];
        }
    }

    private function createRegistrationToken(array $data): string
    {
        $token = rtrim(
            strtr(base64_encode(random_bytes(48)), '+/', '-_'),
            '='
        );

        Cache::store('redis')->put(
            'oauth:registration:' . hash('sha256', $token),
            $data,
            600
        );

        return $token;
    }

    public function consumeRegistrationToken(string $token): ?array
    {
        if (blank($token)) {
            return null;
        }

        $cache = Cache::store('redis');

        $key = 'oauth:registration:' . hash('sha256', $token);

        try {
            return $cache->lock("{$key}:lock", 5)->block(
                3,
                function () use ($cache, $key): ?array {
                    $data = $cache->get($key);

                    if (!is_array($data)) {
                        return null;
                    }

                    $cache->forget($key);

                    return $data;
                }
            );
        } catch (LockTimeoutException) {
            return null;
        }
    }

}

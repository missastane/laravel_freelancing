<?php

namespace App\Http\Services\Auth;

use App\Events\User\SocialAccountConnected;
use App\Http\Services\User\SocialAccountService;
use App\Models\User\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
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

    private function getRedirectUrl(
        string $provider,
        string $state,
        string $redirectUrl
    ): string {
        $driver = Socialite::buildProvider(
            match ($provider) {
                'google' => \Laravel\Socialite\Two\GoogleProvider::class,
                'github' => \Laravel\Socialite\Two\GithubProvider::class,
                'linkedin-openid' => \Laravel\Socialite\Two\LinkedInOpenIdProvider::class,
                default => throw new InvalidArgumentException('Unsupported OAuth provider.'),
            },
            array_merge(config("services.{$provider}"), [
                'redirect' => $redirectUrl,
            ])
        )->stateless();

        return match ($provider) {
            'google' => $driver
                ->with(['state' => $state])
                ->redirect()
                ->getTargetUrl(),

            'github' => $driver
                ->scopes(['read:user', 'user:email'])
                ->with(['state' => $state])
                ->redirect()
                ->getTargetUrl(),

            'linkedin-openid' => $driver
                ->scopes(['openid', 'profile', 'email'])
                ->with(['state' => $state])
                ->redirect()
                ->getTargetUrl(),
        };
    }

    public function redirect(
        string $provider,
        string $clientType,
        ?string $codeChallenge = null
    ): array {
        return $this->createRedirect(
            provider: $provider,
            clientType: $clientType,
            codeChallenge: $codeChallenge
        );
    }

    public function connectRedirect(
        string $provider,
        string $clientType,
        ?string $codeChallenge,
        User $user
    ): array {
        return $this->createRedirect(
            provider: $provider,
            clientType: $clientType,
            codeChallenge: $codeChallenge,
            additionalState: [
                'flow' => 'connect',
                'user_id' => $user->getKey(),
            ]
        );
    }

    private function createRedirect(
        string $provider,
        string $clientType,
        ?string $codeChallenge,
        array $additionalState = []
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

        $cache->put($key, array_merge([
            'client_type' => $clientType,
            'code_challenge' => $codeChallenge,
        ], $additionalState), self::STATE_TTL);

        try {
            $redirectUrl = !empty($additionalState['flow'])
                && $additionalState['flow'] === 'connect'
                ? config("services.{$provider}.connect_redirect")
                : config("services.{$provider}.redirect");

            if (blank($redirectUrl)) {
                throw new InvalidArgumentException(
                    "OAuth redirect URL is not configured for provider [{$provider}]."
                );
            }

            $url = $this->getRedirectUrl($provider, $state, $redirectUrl);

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

    public function getProviderUser(
        string $provider,
        bool $isConnect = false
    ): SocialiteUser {
        $redirectUrl = $isConnect
            ? config("services.{$provider}.connect_redirect")
            : config("services.{$provider}.redirect");

        if (blank($redirectUrl)) {
            throw new InvalidArgumentException(
                "OAuth redirect URL is not configured for provider [{$provider}]."
            );
        }

        $providerClass = match ($provider) {
            'google' => \Laravel\Socialite\Two\GoogleProvider::class,
            'github' => \Laravel\Socialite\Two\GithubProvider::class,
            'linkedin-openid' => \Laravel\Socialite\Two\LinkedInOpenIdProvider::class,
            default => throw new InvalidArgumentException(
                'Unsupported OAuth provider.'
            ),
        };

        return Socialite::buildProvider(
            $providerClass,
            array_merge(config("services.{$provider}"), [
                'redirect' => $redirectUrl,
            ])
        )->stateless()->user();
    }

    private function getProviderEmailData(
        string $provider,
        SocialiteUser $providerUser
    ): array {
        return match ($provider) {
            'google' => [
                'email' => $providerUser->getEmail(),
                'verified' => (bool) (
                    $providerUser->getRaw()['verified_email'] ?? false
                ),
            ],

            'github' => $this->getGitHubEmailData($providerUser),

            'linkedin-openid' => [
                'email' => $providerUser->getEmail(),
                'verified' => (bool) (
                    $providerUser->getRaw()['email_verified'] ?? false
                ),
            ],

            default => throw new InvalidArgumentException(
                'Unsupported OAuth provider.'
            ),
        };
    }

    private function getGitHubEmailData(
        SocialiteUser $providerUser
    ): array {
        $accessToken = data_get($providerUser, 'token');

        if (blank($accessToken)) {
            throw new \RuntimeException(
                'GitHub access token is missing.'
            );
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(10)
            ->get('https://api.github.com/user/emails');

        if (!$response->successful()) {
            throw new \RuntimeException(
                'Failed to retrieve GitHub email addresses.'
            );
        }

        $emails = $response->json();

        if (!is_array($emails)) {
            throw new \RuntimeException(
                'Invalid GitHub email response.'
            );
        }

        foreach ($emails as $emailData) {
            if (
                ($emailData['primary'] ?? false) === true &&
                ($emailData['verified'] ?? false) === true
            ) {
                return [
                    'email' => $emailData['email'] ?? null,
                    'verified' => true,
                ];
            }
        }

        return [
            'email' => null,
            'verified' => false,
        ];
    }

    private function getProviderProfileData(
        string $provider,
        SocialiteUser $providerUser
    ): array {
        return match ($provider) {
            'google', 'github', 'linkedin-openid' => [
                'name' => filled($providerUser->getName())
                    ? $providerUser->getName()
                    : $providerUser->getNickname(),
                'avatar' => $providerUser->getAvatar(),
            ],

            default => throw new InvalidArgumentException(
                'Unsupported OAuth provider.'
            ),
        };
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
                'message' => __('errors.oauth_access_denied', ['provider' => $provider]),
                'code' => 400,
            ];
        }

        try {
            $providerUser = $this->getProviderUser($provider);
            $providerUserId = $providerUser->getId();
            $emailData = $this->getProviderEmailData(
                $provider,
                $providerUser
            );

            $email = strtolower(trim($emailData['email'] ?? ''));

            $profileData = $this->getProviderProfileData(
                $provider,
                $providerUser
            );

            $emailVerified = $emailData['verified'];

            if (
                blank($providerUserId) ||
                blank($email) ||
                !$emailVerified
            ) {
                return [
                    'status' => false,
                    'message' => __('errors.oauth_invalid_user_data', ['provider' => $provider]),
                    'code' => 422,
                ];
            }

            // Check whether this social account is already connected.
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

                // Automatically connect the social account
                // if it has not been connected before.
                if (!$socialAccount) {
                    $this->socialAccountService->connect(
                        $existingUser,
                        [
                            'provider' => $provider,
                            'provider_user_id' => $providerUserId,
                            'provider_email' => $email,
                            'provider_name' => $profileData['name'],
                            'avatar' => $profileData['avatar'],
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
                        'provider_email' => $email,
                    ],
                    'code' => 200,
                ];
            }

            // A new user must complete registration by selecting a role.
            $registrationToken = $this->createRegistrationToken([
                'provider' => $provider,
                'provider_user_id' => $providerUserId,
                'email' => $email,
                'name' => $profileData['name'],
                'avatar' => $profileData['avatar'],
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
                'message' => __('errors.oauth_failed', ['provider' => $provider]),
                'code' => 401,
            ];
        }
    }

    public function connectCallback(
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

        if (
            !$stateData ||
            ($stateData['flow'] ?? null) !== 'connect' ||
            blank($stateData['user_id'] ?? null)
        ) {
            return [
                'status' => false,
                'message' => __('errors.oauth_invalid_state'),
                'code' => 400,
            ];
        }

        $clientType = $stateData['client_type'];

        if (!in_array($clientType, ['web', 'mobile'], true)) {
            return [
                'status' => false,
                'message' => __('errors.oauth_invalid_state'),
                'code' => 400,
            ];
        }

        if (filled($providerError)) {
            return [
                'status' => false,
                'message' => __('errors.oauth_access_denied', [
                    'provider' => $provider,
                ]),
                'client_type' => $clientType,
                'code' => 400,
            ];
        }

        try {
            $user = User::query()->find($stateData['user_id']);

            if (!$user) {
                return [
                    'status' => false,
                    'message' => __('errors.oauth_invalid_state'),
                    'client_type' => $clientType,
                    'code' => 400,
                ];
            }

            $providerUser = $this->getProviderUser($provider, true);
            $providerUserId = $providerUser->getId();

            if (blank($providerUserId)) {
                return [
                    'status' => false,
                    'message' => __('errors.oauth_invalid_user_data', [
                        'provider' => $provider,
                    ]),
                    'client_type' => $clientType,
                    'code' => 422,
                ];
            }

            $socialAccount = $this->socialAccountService
                ->findByProviderIdentity($provider, (string) $providerUserId);

            if ($socialAccount) {
                // This identity is already connected to another Karinja user.
                if ($socialAccount->user_id !== $user->id) {
                    return [
                        'status' => false,
                        'message' => __(
                            'errors.oauth_account_already_connected',
                            [
                                'provider' => $provider
                            ]
                        ),
                        'client_type' => $clientType,
                        'code' => 409,
                    ];
                }

                // The identity is already connected to the current user.
                return [
                    'status' => true,
                    'data' => [
                        'provider' => $provider,
                        'already_connected' => true,
                    ],
                    'client_type' => $clientType,
                    'code' => 200,
                ];
            }

            $profileData = $this->getProviderProfileData(
                $provider,
                $providerUser
            );

            $providerEmail = $providerUser->getEmail();

            $normalizedProviderEmail = filled($providerEmail)
                ? strtolower(trim($providerEmail))
                : null;

            $this->socialAccountService->connect($user, [
                'provider' => $provider,
                'provider_user_id' => (string) $providerUserId,
                'provider_email' => $normalizedProviderEmail,
                'provider_name' => $profileData['name'],
                'avatar' => $profileData['avatar'],
            ]);

            event(new SocialAccountConnected(
                user: $user,
                provider: $provider,
                providerEmail: $normalizedProviderEmail,
            ));

            return [
                'status' => true,
                'data' => [
                    'provider' => $provider,
                    'already_connected' => false,
                ],
                'client_type' => $clientType,
                'code' => 200,
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'status' => false,
                'message' => __('errors.oauth_failed', [
                    'provider' => $provider,
                ]),
                'client_type' => $clientType,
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

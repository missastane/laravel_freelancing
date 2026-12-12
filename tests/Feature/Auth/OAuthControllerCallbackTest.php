<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthMobileHandoffService;
use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class OAuthControllerCallbackTest extends TestCase
{
    use RefreshDatabase;
    protected function mockOAuthService(array $result): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('google', 'invalid-state')
            ->andReturn('oauth_state_google_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->with(
                'google',
                'invalid-state',
                null,
                null
            )
            ->andReturn($result);

        $this->app->instance(OAuthService::class, $oauthService);
    }

    protected function mockControllerDependencies(): void
    {
        $this->app->instance(
            UserService::class,
            Mockery::mock(UserService::class)
        );

        $this->app->instance(
            OAuthMobileHandoffService::class,
            Mockery::mock(OAuthMobileHandoffService::class)
        );
    }

    public function test_it_returns_error_and_expires_state_cookie_when_callback_state_is_invalid(): void
    {
        $this->mockOAuthService([
            'status' => false,
            'message' => 'Invalid OAuth state.',
            'code' => 400,
        ]);

        $this->mockControllerDependencies();

        $response = $this->getJson(
            '/api/auth/oauth/google/callback?state=invalid-state'
        );

        $response->assertStatus(400);

        $cookie = collect($response->headers->getCookies())
            ->first(
                fn($cookie) => $cookie->getName() === 'oauth_state_google_test'
            );

        $this->assertNotNull($cookie);
        $this->assertSame('', $cookie->getValue());
        $this->assertLessThanOrEqual(0, $cookie->getMaxAge());
    }

    public function test_it_authenticates_existing_web_user_and_sets_auth_cookies(): void
    {
        $user = \App\Models\User\User::factory()->create();

        $codeChallenge = str_repeat('a', 43);
        $handoffCode = str_repeat('b', 43);

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('google', 'valid-state')
            ->andReturn('oauth_state_google_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->with('google', 'valid-state', null, null)
            ->andReturn([
                'status' => true,
                'data' => [
                    'client_type' => 'web',
                    'next_step' => 'existing_account',
                    'code_challenge' => $codeChallenge,
                    'user' => $user,
                ],
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->with(
                $user,
                Mockery::on(
                    fn(array $data) =>
                        $data['client_type'] === 'web' &&
                        $data['remember_me'] === true &&
                        $data['trusted_device_token'] === null
                )
            )
            ->andReturn([
                'status' => true,
                'message' => 'Login successful.',
                'code' => 200,
                'data' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                    'token_type' => 'bearer',
                    'requires_two_factor' => false,
                ],
            ]);

        $this->app->instance(UserService::class, $userService);

        $handoffService = Mockery::mock(OAuthMobileHandoffService::class);

        $handoffService->shouldReceive('create')
            ->once()
            ->with(
                Mockery::on(
                    fn(array $payload) =>
                        ($payload['next_step'] ?? null) === 'authenticated' &&
                        ($payload['data']['access_token'] ?? null) === 'test-access-token' &&
                        ($payload['data']['refresh_token'] ?? null) === 'test-refresh-token' &&
                        ($payload['message'] ?? null) === 'Login successful.' &&
                        ($payload['code'] ?? null) === 200
                ),
                $codeChallenge
            )
            ->andReturn($handoffCode);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            $handoffService
        );

        $response = $this->get(
            '/api/auth/oauth/google/callback?state=valid-state'
        );

        $expectedRedirectUrl = rtrim(
            config('services.frontend_url'),
            '/'
        ) . '/auth/oauth/callback?' . http_build_query([
                'code' => $handoffCode,
            ]);

        $response->assertRedirect($expectedRedirectUrl);

        $stateCookie = collect($response->headers->getCookies())
            ->first(
                fn($cookie) => $cookie->getName() === 'oauth_state_google_test'
            );

        $this->assertNotNull($stateCookie);
        $this->assertSame('', $stateCookie->getValue());
        $this->assertLessThanOrEqual(0, $stateCookie->getMaxAge());
    }

    public function test_it_returns_two_factor_challenge_for_existing_web_user(): void
    {
        $user = \App\Models\User\User::factory()->create();

        $codeChallenge = str_repeat('a', 43);
        $handoffCode = str_repeat('b', 43);

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('google', 'valid-state')
            ->andReturn('oauth_state_google_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->andReturn([
                'status' => true,
                'data' => [
                    'client_type' => 'web',
                    'next_step' => 'existing_account',
                    'code_challenge' => $codeChallenge,
                    'user' => $user,
                ],
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->with(
                $user,
                Mockery::on(
                    fn(array $data) =>
                        $data['client_type'] === 'web' &&
                        $data['remember_me'] === true
                )
            )
            ->andReturn([
                'status' => true,
                'message' => 'Two-factor authentication required.',
                'code' => 200,
                'data' => [
                    'requires_two_factor' => true,
                    'challenge_token' => 'test-challenge-token',
                    'expires_in' => 300,
                ],
            ]);

        $this->app->instance(UserService::class, $userService);

        $handoffService = Mockery::mock(OAuthMobileHandoffService::class);

        $handoffService->shouldReceive('create')
            ->once()
            ->with(
                Mockery::on(
                    fn(array $payload) =>
                        ($payload['next_step'] ?? null) === 'two_factor' &&
                        ($payload['data']['requires_two_factor'] ?? false) === true &&
                        ($payload['data']['challenge_token'] ?? null) === 'test-challenge-token' &&
                        ($payload['message'] ?? null) === 'Two-factor authentication required.' &&
                        ($payload['code'] ?? null) === 200
                ),
                $codeChallenge
            )
            ->andReturn($handoffCode);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            $handoffService
        );

        $response = $this->get(
            '/api/auth/oauth/google/callback?state=valid-state'
        );

        $expectedRedirectUrl = rtrim(
            config('services.frontend_url'),
            '/'
        ) . '/auth/oauth/callback?' . http_build_query([
                'code' => $handoffCode,
            ]);

        $response->assertRedirect($expectedRedirectUrl);

        $cookieNames = collect($response->headers->getCookies())
            ->map(fn($cookie) => $cookie->getName());

        $this->assertNotContains('refresh_token', $cookieNames);
        $this->assertNotContains('XSRF-TOKEN', $cookieNames);
        $this->assertContains('oauth_state_google_test', $cookieNames);
    }

    public function test_it_creates_mobile_handoff_for_authenticated_user(): void
    {
        $user = \App\Models\User\User::factory()->create();

        $challenge = str_repeat('a', 43);

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('google', 'valid-state')
            ->andReturn('oauth_state_google_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->andReturn([
                'status' => true,
                'data' => [
                    'client_type' => 'mobile',
                    'code_challenge' => $challenge,
                    'next_step' => 'existing_account',
                    'user' => $user,
                ],
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->with(
                $user,
                Mockery::on(
                    fn(array $data) =>
                        $data['client_type'] === 'mobile' &&
                        $data['remember_me'] === true &&
                        $data['trusted_device_token'] === null
                )
            )
            ->andReturn([
                'status' => true,
                'message' => 'Login successful.',
                'code' => 200,
                'data' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                    'requires_two_factor' => false,
                ],
            ]);

        $this->app->instance(UserService::class, $userService);

        $handoffService = Mockery::mock(OAuthMobileHandoffService::class);

        $handoffService->shouldReceive('create')
            ->once()
            ->with(
                [
                    'next_step' => 'authenticated',
                    'data' => [
                        'access_token' => 'test-access-token',
                        'refresh_token' => 'test-refresh-token',
                        'requires_two_factor' => false,
                    ],
                ],
                $challenge
            )
            ->andReturn('test-one-time-code');

        $this->app->instance(
            OAuthMobileHandoffService::class,
            $handoffService
        );

        config([
            'services.oauth.mobile_redirect_uri' => 'myapp://oauth/callback',
        ]);

        $response = $this->get(
            '/api/auth/oauth/google/callback?state=valid-state'
        );

        $response->assertRedirect(
            'myapp://oauth/callback?code=test-one-time-code'
        );
    }

    public function test_it_creates_mobile_handoff_for_two_factor_challenge(): void
    {
        $user = \App\Models\User\User::factory()->create();

        $challenge = str_repeat('b', 43);

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('google', 'valid-state')
            ->andReturn('oauth_state_google_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->andReturn([
                'status' => true,
                'data' => [
                    'client_type' => 'mobile',
                    'code_challenge' => $challenge,
                    'next_step' => 'existing_account',
                    'user' => $user,
                ],
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $authData = [
            'requires_two_factor' => true,
            'challenge_token' => 'test-challenge-token',
            'expires_in' => 300,
        ];

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->with(
                $user,
                Mockery::on(
                    fn(array $data) =>
                        $data['client_type'] === 'mobile' &&
                        $data['remember_me'] === true
                )
            )
            ->andReturn([
                'status' => true,
                'message' => 'Two-factor authentication required.',
                'code' => 200,
                'data' => $authData,
            ]);

        $this->app->instance(UserService::class, $userService);

        $handoffService = Mockery::mock(OAuthMobileHandoffService::class);

        $handoffService->shouldReceive('create')
            ->once()
            ->with([
                'next_step' => 'two_factor',
                'data' => $authData,
            ], $challenge)
            ->andReturn('test-two-factor-code');

        $this->app->instance(
            OAuthMobileHandoffService::class,
            $handoffService
        );

        config([
            'services.oauth.mobile_redirect_uri' => 'myapp://oauth/callback',
        ]);

        $response = $this->get(
            '/api/auth/oauth/google/callback?state=valid-state'
        );

        $response->assertRedirect(
            'myapp://oauth/callback?code=test-two-factor-code'
        );
    }

    public function test_it_creates_mobile_handoff_for_new_user_registration(): void
    {
        $challenge = str_repeat('c', 43);

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('google', 'valid-state')
            ->andReturn('oauth_state_google_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->andReturn([
                'status' => true,
                'data' => [
                    'client_type' => 'mobile',
                    'code_challenge' => $challenge,
                    'next_step' => 'complete_registration',
                    'registration_token' => 'test-registration-token',
                    'expires_in' => 600,
                ],
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = Mockery::mock(UserService::class);

        $userService->shouldNotReceive('authenticateUser');

        $this->app->instance(UserService::class, $userService);

        $handoffService = Mockery::mock(OAuthMobileHandoffService::class);

        $handoffService->shouldReceive('create')
            ->once()
            ->with([
                'next_step' => 'complete_registration',
                'registration_token' => 'test-registration-token',
                'expires_in' => 600,
            ], $challenge)
            ->andReturn('test-registration-code');

        $this->app->instance(
            OAuthMobileHandoffService::class,
            $handoffService
        );

        config([
            'services.oauth.mobile_redirect_uri' => 'myapp://oauth/callback',
        ]);

        $response = $this->get(
            '/api/auth/oauth/google/callback?state=valid-state'
        );

        $response->assertRedirect(
            'myapp://oauth/callback?code=test-registration-code'
        );
    }

    public function test_it_returns_authentication_error_for_existing_web_user(): void
    {
        $user = \App\Models\User\User::factory()->create();

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('google', 'valid-state')
            ->andReturn('oauth_state_google_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->andReturn([
                'status' => true,
                'data' => [
                    'client_type' => 'web',
                    'next_step' => 'existing_account',
                    'user' => $user,
                ],
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->andReturn([
                'status' => false,
                'message' => 'Your account is blocked.',
                'code' => 403,
            ]);

        $this->app->instance(UserService::class, $userService);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            Mockery::mock(OAuthMobileHandoffService::class)
        );

        $response = $this->getJson(
            '/api/auth/oauth/google/callback?state=valid-state'
        );

        $response->assertStatus(403);

        $cookies = collect($response->headers->getCookies());

        $stateCookie = $cookies->first(
            fn($cookie) => $cookie->getName() === 'oauth_state_google_test'
        );

        $this->assertNotNull($stateCookie);
        $this->assertSame('', $stateCookie->getValue());
        $this->assertLessThanOrEqual(0, $stateCookie->getMaxAge());

        $this->assertNotContains(
            'refresh_token',
            $cookies->map(fn($cookie) => $cookie->getName())
        );
    }

    public function test_it_passes_trusted_device_token_to_authentication_service(): void
    {
        $user = \App\Models\User\User::factory()->create();

        $trustedDeviceToken = 'existing-trusted-device-token';
        $codeChallenge = str_repeat('a', 43);
        $handoffCode = str_repeat('b', 43);

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('google', 'valid-state')
            ->andReturn('oauth_state_google_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->andReturn([
                'status' => true,
                'data' => [
                    'client_type' => 'web',
                    'next_step' => 'existing_account',
                    'code_challenge' => $codeChallenge,
                    'user' => $user,
                ],
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = Mockery::mock(UserService::class);

        $receivedData = null;

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->with(
                $user,
                Mockery::on(function (array $data) use (&$receivedData) {
                    $receivedData = $data;

                    return true;
                })
            )
            ->andReturn([
                'status' => true,
                'message' => 'Login successful.',
                'code' => 200,
                'data' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                    'requires_two_factor' => false,
                ],
            ]);

        $this->app->instance(UserService::class, $userService);

        $handoffService = Mockery::mock(OAuthMobileHandoffService::class);

        $handoffService->shouldReceive('create')
            ->once()
            ->with(
                Mockery::type('array'),
                $codeChallenge
            )
            ->andReturn($handoffCode);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            $handoffService
        );

        $response = $this->call(
            'GET',
            '/api/auth/oauth/google/callback?state=valid-state',
            [],
            [
                'trusted_device' => $trustedDeviceToken,
            ],
            [],
            [
                'HTTP_ACCEPT' => 'application/json',
            ]
        );

        $this->assertSame(
            $trustedDeviceToken,
            $receivedData['trusted_device_token'] ?? null
        );

        $this->assertSame('web', $receivedData['client_type']);
        $this->assertTrue($receivedData['remember_me']);

        $response->assertRedirect(
            rtrim(config('services.frontend_url'), '/') .
            '/auth/oauth/callback?' .
            http_build_query(['code' => $handoffCode])
        );

        $cookies = collect($response->headers->getCookies());

        $this->assertNotNull(
            $cookies->first(
                fn($cookie) => $cookie->getName() === 'oauth_state_google_test'
            )
        );

        $this->assertNull(
            $cookies->first(
                fn($cookie) => $cookie->getName() === 'refresh_token'
            )
        );
    }

}

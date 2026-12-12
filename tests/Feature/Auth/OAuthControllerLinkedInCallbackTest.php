<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthMobileHandoffService;
use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\UserService;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class OAuthControllerLinkedInCallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_error_and_expires_linkedin_state_cookie_when_callback_state_is_invalid(): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('linkedin-openid', 'invalid-state')
            ->andReturn('oauth_state_linkedin_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->with('linkedin-openid', 'invalid-state', null, null)
            ->andReturn([
                'status' => false,
                'message' => 'Invalid OAuth state.',
                'code' => 400,
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $this->bindControllerDependencies();

        $response = $this->getJson(
            '/api/auth/oauth/linkedin-openid/callback?state=invalid-state'
        );

        $response->assertStatus(400);

        $cookie = collect($response->headers->getCookies())
            ->first(
                fn($cookie) =>
                    $cookie->getName() === 'oauth_state_linkedin_test'
            );

        $this->assertNotNull($cookie);
        $this->assertSame('', $cookie->getValue());
        $this->assertLessThanOrEqual(0, $cookie->getMaxAge());
        $this->assertSame(
            '/api/auth/oauth/linkedin-openid/callback',
            $cookie->getPath()
        );
    }

    public function test_it_authenticates_existing_web_user_with_linkedin_and_creates_handoff(): void
    {
        $user = User::factory()->create();

        $codeChallenge = str_repeat('a', 43);
        $handoffCode = str_repeat('b', 43);

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('linkedin-openid', 'valid-state')
            ->andReturn('oauth_state_linkedin_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->with('linkedin-openid', 'valid-state', null, null)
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
                        ($payload['data']['refresh_token'] ?? null) === 'test-refresh-token'
                ),
                $codeChallenge
            )
            ->andReturn($handoffCode);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            $handoffService
        );

        $response = $this->get(
            '/api/auth/oauth/linkedin-openid/callback?state=valid-state'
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
                fn($cookie) =>
                    $cookie->getName() === 'oauth_state_linkedin_test'
            );

        $this->assertNotNull($stateCookie);
        $this->assertSame('', $stateCookie->getValue());
        $this->assertLessThanOrEqual(0, $stateCookie->getMaxAge());
        $this->assertSame(
            '/api/auth/oauth/linkedin-openid/callback',
            $stateCookie->getPath()
        );
    }

    public function test_it_creates_mobile_handoff_for_new_linkedin_user_registration(): void
    {
        $challenge = str_repeat('c', 43);

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('linkedin-openid', 'valid-state')
            ->andReturn('oauth_state_linkedin_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->with('linkedin-openid', 'valid-state', null, null)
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
            '/api/auth/oauth/linkedin-openid/callback?state=valid-state'
        );

        $response->assertRedirect(
            'myapp://oauth/callback?code=test-registration-code'
        );
    }

    public function test_it_returns_error_and_expires_linkedin_state_cookie_when_user_denies_access(): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('linkedin-openid', 'valid-state')
            ->andReturn('oauth_state_linkedin_test');

        $oauthService->shouldReceive('callback')
            ->once()
            ->with(
                'linkedin-openid',
                'valid-state',
                null,
                'access_denied'
            )
            ->andReturn([
                'status' => false,
                'message' => __('errors.oauth_access_denied'),
                'code' => 400,
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $this->bindControllerDependencies();

        $response = $this->getJson(
            '/api/auth/oauth/linkedin-openid/callback?' .
            http_build_query([
                'state' => 'valid-state',
                'error' => 'access_denied',
            ])
        );

        $response->assertStatus(400);

        $cookie = collect($response->headers->getCookies())
            ->first(
                fn($cookie) =>
                    $cookie->getName() === 'oauth_state_linkedin_test'
            );

        $this->assertNotNull($cookie);
        $this->assertSame('', $cookie->getValue());
        $this->assertLessThanOrEqual(0, $cookie->getMaxAge());
    }

    public function test_it_returns_error_when_linkedin_callback_has_no_state(): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldNotReceive('cookieName');

        $oauthService->shouldReceive('callback')
            ->once()
            ->with('linkedin-openid', null, null, null)
            ->andReturn([
                'status' => false,
                'message' => 'Invalid OAuth state.',
                'code' => 400,
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $this->bindControllerDependencies();

        $response = $this->getJson(
            '/api/auth/oauth/linkedin-openid/callback'
        );

        $response->assertStatus(400);

        $cookieNames = collect($response->headers->getCookies())
            ->map(fn($cookie) => $cookie->getName());

        $this->assertNotContains(
            'oauth_state_linkedin_test',
            $cookieNames
        );
    }

    private function bindControllerDependencies(): void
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
}

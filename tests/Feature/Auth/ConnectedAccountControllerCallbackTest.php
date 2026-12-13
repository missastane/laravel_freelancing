<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ConnectedAccountControllerCallbackTest extends TestCase
{
    use RefreshDatabase;
    private const STATE = 'valid-state';

    private const COOKIE_NAME = 'oauth_state_google_test';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.frontend_url' => 'http://localhost:5173',
            'services.oauth.mobile_redirect_uri' => 'myapp://oauth/callback',
        ]);
    }

    private function mockOAuthService(array $result): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('cookieName')
            ->once()
            ->with('google', self::STATE)
            ->andReturn(self::COOKIE_NAME);

        $oauthService->shouldReceive('connectCallback')
            ->once()
            ->with(
                'google',
                self::STATE,
                null,
                null
            )
            ->andReturn($result);

        $this->app->instance(OAuthService::class, $oauthService);
    }

    public function test_it_redirects_to_web_settings_after_successful_connection(): void
    {
        $this->mockOAuthService([
            'status' => true,
            'data' => [
                'provider' => 'google',
                'already_connected' => false,
            ],
            'client_type' => 'web',
            'code' => 200,
        ]);

        $response = $this->get(
            '/api/auth/connected-accounts/google/callback?state=' . self::STATE
        );

        $response->assertRedirect(
            'http://localhost:5173/settings/connections?' .
            http_build_query([
                'flow' => 'connect',
                'connection' => 'success',
            ])
        );

        $this->assertStateCookieExpired($response);
    }

    public function test_it_redirects_to_web_settings_with_error_when_connection_fails(): void
    {
        $this->mockOAuthService([
            'status' => false,
            'message' => 'Account already connected.',
            'client_type' => 'web',
            'code' => 409,
        ]);

        $response = $this->get(
            '/api/auth/connected-accounts/google/callback?state=' . self::STATE
        );

        $response->assertRedirect(
            'http://localhost:5173/settings/connections?' .
            http_build_query([
                'flow' => 'connect',
                'connection' => 'error',
                'reason' => 409,
            ])
        );

        $this->assertStateCookieExpired($response);
    }

    public function test_it_redirects_to_mobile_deep_link_after_successful_connection(): void
    {
        $this->mockOAuthService([
            'status' => true,
            'data' => [
                'provider' => 'google',
                'already_connected' => false,
            ],
            'client_type' => 'mobile',
            'code' => 200,
        ]);

        $response = $this->get(
            '/api/auth/connected-accounts/google/callback?state=' . self::STATE
        );

        $response->assertRedirect(
            'myapp://oauth/callback?' .
            http_build_query([
                'flow' => 'connect',
                'connection' => 'success',
            ])
        );

        $this->assertNoStateCookie($response);
    }

    public function test_it_redirects_to_mobile_deep_link_with_error_when_connection_fails(): void
    {
        $this->mockOAuthService([
            'status' => false,
            'message' => 'Account already connected.',
            'client_type' => 'mobile',
            'code' => 409,
        ]);

        $response = $this->get(
            '/api/auth/connected-accounts/google/callback?state=' . self::STATE
        );

        $response->assertRedirect(
            'myapp://oauth/callback?' .
            http_build_query([
                'flow' => 'connect',
                'connection' => 'error',
                'reason' => 409,
            ])
        );

        $this->assertNoStateCookie($response);
    }

    public function test_it_returns_not_found_for_unsupported_provider(): void
    {
        $response = $this->get(
            '/api/auth/connected-accounts/unsupported/callback?state=' . self::STATE
        );

        $response->assertNotFound();
    }

    private function assertStateCookieExpired($response): void
    {
        $cookie = collect($response->headers->getCookies())
            ->first(
                fn($cookie) => $cookie->getName() === self::COOKIE_NAME
            );

        $this->assertNotNull($cookie);
        $this->assertSame('', $cookie->getValue());
        $this->assertSame(
            '/api/auth/connected-accounts/google/callback',
            $cookie->getPath()
        );
        $this->assertLessThanOrEqual(0, $cookie->getMaxAge());
    }

    private function assertNoStateCookie($response): void
    {
        $cookie = collect($response->headers->getCookies())
            ->first(
                fn($cookie) => $cookie->getName() === self::COOKIE_NAME
            );

        $this->assertNull($cookie);
    }
}

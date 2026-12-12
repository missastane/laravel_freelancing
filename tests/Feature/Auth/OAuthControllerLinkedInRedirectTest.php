<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthMobileHandoffService;
use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class OAuthControllerLinkedInRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function mockOAuthService(array $result): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('redirect')
            ->once()
            ->with(
                'linkedin-openid',
                Mockery::type('string'),
                Mockery::any()
            )
            ->andReturn($result);

        $this->app->instance(OAuthService::class, $oauthService);
    }

    protected function bindDependencies(): void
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

    public function test_it_returns_linkedin_redirect_url_and_sets_state_cookie_for_web(): void
    {
        $state = str_repeat('a', 43);

        $this->mockOAuthService([
            'url' => 'https://www.linkedin.com/oauth/v2/authorization',
            'state' => $state,
            'cookie_name' => 'oauth_state_linkedin_test',
        ]);

        $this->bindDependencies();

        $response = $this->getJson(
            '/api/auth/oauth/linkedin-openid/redirect?' .
            http_build_query([
                'client_type' => 'web',
                'code_challenge' => str_repeat('d', 43),
            ])
        );

        $response->assertOk()
            ->assertJsonPath(
                'data.url',
                'https://www.linkedin.com/oauth/v2/authorization'
            );

        $cookie = collect($response->headers->getCookies())
            ->first(
                fn($cookie) =>
                    $cookie->getName() === 'oauth_state_linkedin_test'
            );

        $this->assertNotNull($cookie);
        $this->assertSame($state, $cookie->getValue());
        $this->assertSame(
            '/api/auth/oauth/linkedin-openid/callback',
            $cookie->getPath()
        );
        $this->assertTrue($cookie->isHttpOnly());
    }

    public function test_it_returns_linkedin_redirect_url_without_state_cookie_for_mobile(): void
    {
        $this->mockOAuthService([
            'url' => 'https://www.linkedin.com/oauth/v2/authorization',
            'state' => str_repeat('b', 43),
            'cookie_name' => 'oauth_state_linkedin_test',
        ]);

        $this->bindDependencies();

        $response = $this->getJson(
            '/api/auth/oauth/linkedin-openid/redirect?' .
            http_build_query([
                'client_type' => 'mobile',
                'code_challenge' => str_repeat('c', 43),
            ])
        );

        $response->assertOk()
            ->assertJsonPath(
                'data.url',
                'https://www.linkedin.com/oauth/v2/authorization'
            );

        $cookieNames = collect($response->headers->getCookies())
            ->map(fn($cookie) => $cookie->getName());

        $this->assertNotContains(
            'oauth_state_linkedin_test',
            $cookieNames
        );
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthMobileHandoffService;
use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Mockery;
use Tests\TestCase;

class OAuthControllerRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function mockOAuthService(array $result): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService->shouldReceive('redirect')
            ->once()
            ->with(
                'google',
                Mockery::type('string'),
                Mockery::any()
            )
            ->andReturn($result);

        $this->app->instance(OAuthService::class, $oauthService);
    }

    protected function testDependencies(): void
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

    public function test_it_returns_google_redirect_url_and_sets_state_cookie_for_web(): void
    {
        $state = str_repeat('a', 43);

        $this->mockOAuthService([
            'url' => 'https://accounts.google.com/oauth/authorize',
            'state' => $state,
            'cookie_name' => 'oauth_state_google_test',
        ]);

        $this->testDependencies();
        
        $response = $this->getJson('/api/auth/oauth/google/redirect?' . http_build_query([
            'client_type' => 'web',
            'code_challenge' => str_repeat('d', 43),
        ]));

        $response->assertOk()
            ->assertJsonPath(
                'data.url',
                'https://accounts.google.com/oauth/authorize'
            );

        $cookie = collect($response->headers->getCookies())
            ->first(
                fn($cookie) => $cookie->getName() === 'oauth_state_google_test'
            );

        $this->assertNotNull($cookie);
        $this->assertSame($state, $cookie->getValue());
        $this->assertSame('/api/auth/oauth/google/callback', $cookie->getPath());
        $this->assertTrue($cookie->isHttpOnly());
    }

    public function test_it_returns_google_redirect_url_without_state_cookie_for_mobile(): void
    {
        $this->mockOAuthService([
            'url' => 'https://accounts.google.com/oauth/authorize',
            'state' => str_repeat('b', 43),
            'cookie_name' => 'oauth_state_google_test',
        ]);

        $this->testDependencies();

        $response = $this->getJson('/api/auth/oauth/google/redirect?' . http_build_query([
            'client_type' => 'mobile',
            'code_challenge' => str_repeat('c', 43),
        ]));

        $response->assertOk()
            ->assertJsonPath(
                'data.url',
                'https://accounts.google.com/oauth/authorize'
            );

        $cookieNames = collect($response->headers->getCookies())
            ->map(fn($cookie) => $cookie->getName());

        $this->assertNotContains('oauth_state_google_test', $cookieNames);
    }


    public function test_it_rejects_redirect_without_client_type(): void
    {
        $response = $this->getJson('/api/auth/oauth/google/redirect');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['client_type']);
    }

    public function test_it_rejects_invalid_client_type(): void
    {
        $response = $this->getJson(
            '/api/auth/oauth/google/redirect?client_type=invalid'
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['client_type']);
    }

    public function test_it_rejects_mobile_redirect_without_valid_code_challenge(): void
    {
        $response = $this->getJson(
            '/api/auth/oauth/google/redirect?client_type=mobile'
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['code_challenge']);
    }

}

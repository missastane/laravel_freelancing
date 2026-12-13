<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthService;
use App\Models\User\AuthSession;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;
use Mockery\MockInterface;
class ConnectedAccountControllerRedirectTest extends TestCase
{
    use RefreshDatabase;
    private MockInterface $oauthService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->oauthService = Mockery::mock(OAuthService::class);

        $this->app->instance(
            OAuthService::class,
            $this->oauthService
        );
    }

    public function test_authenticated_user_can_get_web_connect_redirect(): void
    {
        [$user, $token] = $this->createAuthenticatedUserToken();

        $challenge = str_repeat('a', 43);
        $state = str_repeat('s', 43);
        $cookieName = 'oauth_state_github_test';

        $this->oauthService
            ->shouldReceive('connectRedirect')
            ->once()
            ->with(
                'github',
                'web',
                $challenge,
                Mockery::on(
                    fn($authenticatedUser) =>
                        $authenticatedUser->is($user)
                )
            )
            ->andReturn([
                'url' => 'https://github.com/login/oauth/authorize',
                'state' => $state,
                'cookie_name' => $cookieName,
            ]);

        $response = $this->withHeader(
            'Authorization',
            'Bearer ' . $token
        )->getJson(
                '/api/auth/connected-accounts/github/redirect?' .
                http_build_query([
                    'client_type' => 'web',
                    'code_challenge' => $challenge,
                ])
            );

        $response->assertOk()
            ->assertJsonPath(
                'data.url',
                'https://github.com/login/oauth/authorize'
            );

        $cookie = collect($response->headers->getCookies())
            ->first(
                fn($cookie) => $cookie->getName() === $cookieName
            );

        $this->assertNotNull($cookie);

        $this->assertSame(
            '/api/auth/connected-accounts/github/callback',
            $cookie->getPath()
        );

        $this->assertTrue($cookie->isHttpOnly());
    }

    public function test_authenticated_user_can_get_mobile_connect_redirect(): void
    {
        [$user, $token] = $this->createAuthenticatedUserToken();

        $challenge = str_repeat('b', 43);

        $this->oauthService
            ->shouldReceive('connectRedirect')
            ->once()
            ->with(
                'github',
                'mobile',
                $challenge,
                Mockery::on(
                    fn($authenticatedUser) =>
                        $authenticatedUser->is($user)
                )
            )
            ->andReturn([
                'url' => 'https://github.com/login/oauth/authorize',
                'state' => str_repeat('m', 43),
                'cookie_name' => 'oauth_state_github_mobile',
            ]);

        $response = $this->withHeader(
            'Authorization',
            'Bearer ' . $token
        )->getJson(
                '/api/auth/connected-accounts/github/redirect?' .
                http_build_query([
                    'client_type' => 'mobile',
                    'code_challenge' => $challenge,
                ])
            );

        $response->assertOk()
            ->assertJsonPath(
                'data.url',
                'https://github.com/login/oauth/authorize'
            );

        $this->assertEmpty($response->headers->getCookies());
    }

    public function test_guest_cannot_get_connect_redirect(): void
    {
        $response = $this->getJson(
            '/api/auth/connected-accounts/github/redirect?' .
            http_build_query([
                'client_type' => 'web',
                'code_challenge' => str_repeat('a', 43),
            ])
        );

        $response->assertUnauthorized();

        $this->oauthService
            ->shouldNotReceive('connectRedirect');
    }

    public function test_connect_redirect_requires_valid_client_type(): void
    {
        [, $token] = $this->createAuthenticatedUserToken();

        $response = $this->withHeader(
            'Authorization',
            'Bearer ' . $token
        )->getJson(
                '/api/auth/connected-accounts/github/redirect?' .
                http_build_query([
                    'client_type' => 'desktop',
                    'code_challenge' => str_repeat('a', 43),
                ])
            );

        $response->assertUnprocessable();

        $this->oauthService
            ->shouldNotReceive('connectRedirect');
    }

    public function test_connect_redirect_requires_valid_code_challenge(): void
    {
        [, $token] = $this->createAuthenticatedUserToken();

        $response = $this->withHeader(
            'Authorization',
            'Bearer ' . $token
        )->getJson(
                '/api/auth/connected-accounts/github/redirect?' .
                http_build_query([
                    'client_type' => 'web',
                    'code_challenge' => 'invalid-challenge',
                ])
            );

        $response->assertUnprocessable();

        $this->oauthService
            ->shouldNotReceive('connectRedirect');
    }

    private function createAuthenticatedUserToken(): array
    {
        $user = User::factory()->create();

        $session = AuthSession::create([
            'user_id' => $user->id,
            'client_type' => 'web',
            'remember_me' => false,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'expires_at' => now()->addDay(),
        ]);

        $token = JWTAuth::claims([
            'sid' => $session->id,
        ])->fromUser($user);

        return [$user, $token];
    }
}

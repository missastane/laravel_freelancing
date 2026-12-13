<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\SocialAccountService;
use App\Models\User\User;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class OAuthServiceConnectRedirectTest extends TestCase
{
    private OAuthService $oauthService;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.github.connect_redirect' =>
                'http://localhost:8000/api/auth/connected-accounts/github/callback',
        ]);

        $this->oauthService = new OAuthService(
            app(SocialAccountService::class)
        );
    }

    public function test_it_generates_github_connect_url_and_stores_web_state(): void
    {
        $user = User::factory()->create();
        $challenge = str_repeat('a', 43);

        $driver = $this->mockGitHubDriver();

        Socialite::shouldReceive('buildProvider')
            ->once()
            ->with(
                \Laravel\Socialite\Two\GithubProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/connected-accounts/github/callback'
                )
            )
            ->andReturn($driver);

        $result = $this->oauthService->connectRedirect(
            provider: 'github',
            clientType: 'web',
            codeChallenge: $challenge,
            user: $user
        );

        $this->assertSame(
            'https://github.com/login/oauth/authorize',
            $result['url']
        );

        $this->assertSame(
            $this->oauthService->cookieName(
                'github',
                $result['state']
            ),
            $result['cookie_name']
        );

        $storedState = $this->getStoredState($result['state']);

        $this->assertSame([
            'client_type' => 'web',
            'code_challenge' => $challenge,
            'flow' => 'connect',
            'user_id' => $user->getKey(),
        ], $storedState);
    }

    public function test_it_generates_github_connect_url_and_stores_mobile_state(): void
    {
        $user = User::factory()->create();
        $challenge = str_repeat('b', 43);

        $driver = $this->mockGitHubDriver();

        Socialite::shouldReceive('buildProvider')
            ->once()
            ->with(
                \Laravel\Socialite\Two\GithubProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/connected-accounts/github/callback'
                )
            )
            ->andReturn($driver);

        $result = $this->oauthService->connectRedirect(
            provider: 'github',
            clientType: 'mobile',
            codeChallenge: $challenge,
            user: $user
        );

        $this->assertSame(
            'https://github.com/login/oauth/authorize',
            $result['url']
        );

        $storedState = $this->getStoredState($result['state']);

        $this->assertSame([
            'client_type' => 'mobile',
            'code_challenge' => $challenge,
            'flow' => 'connect',
            'user_id' => $user->getKey(),
        ], $storedState);
    }

    public function test_it_removes_connect_state_when_socialite_redirect_fails(): void
    {
        $user = User::factory()->create();
        $challenge = str_repeat('c', 43);
        $generatedState = null;

        $driver = Mockery::mock();

        $driver->shouldReceive('stateless')
            ->once()
            ->andReturnSelf();

        $driver->shouldReceive('scopes')
            ->once()
            ->with(['read:user', 'user:email'])
            ->andReturnSelf();

        $driver->shouldReceive('with')
            ->once()
            ->with(Mockery::on(function (array $data) use (&$generatedState) {
                $generatedState = $data['state'] ?? null;

                return is_string($generatedState)
                    && strlen($generatedState) === 43;
            }))
            ->andReturnSelf();

        $driver->shouldReceive('redirect')
            ->once()
            ->andThrow(
                new RuntimeException('Socialite redirect failed')
            );

        Socialite::shouldReceive('buildProvider')
            ->once()
            ->with(
                \Laravel\Socialite\Two\GithubProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/connected-accounts/github/callback'
                )
            )
            ->andReturn($driver);

        try {
            $this->oauthService->connectRedirect(
                provider: 'github',
                clientType: 'web',
                codeChallenge: $challenge,
                user: $user
            );

            $this->fail(
                'Expected Socialite redirect exception was not thrown.'
            );
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Socialite redirect failed',
                $exception->getMessage()
            );
        }

        $this->assertNotNull($generatedState);

        $this->assertNull(
            $this->getStoredState($generatedState)
        );
    }

    private function mockGitHubDriver(): object
    {
        $driver = Mockery::mock();

        $driver->shouldReceive('stateless')
            ->once()
            ->andReturnSelf();

        $driver->shouldReceive('scopes')
            ->once()
            ->with(['read:user', 'user:email'])
            ->andReturnSelf();

        $driver->shouldReceive('with')
            ->once()
            ->with(Mockery::on(
                fn(array $data) =>
                    isset($data['state']) &&
                    is_string($data['state']) &&
                    strlen($data['state']) === 43
            ))
            ->andReturnSelf();

        $driver->shouldReceive('redirect')
            ->once()
            ->andReturnSelf();

        $driver->shouldReceive('getTargetUrl')
            ->once()
            ->andReturn(
                'https://github.com/login/oauth/authorize'
            );

        return $driver;
    }

    private function getStoredState(string $state): mixed
    {
        return Cache::store('redis')->get(
            $this->stateCacheKey($state)
        );
    }

    private function stateCacheKey(string $state): string
    {
        return 'oauth:states:github:' . hash('sha256', $state);
    }
}

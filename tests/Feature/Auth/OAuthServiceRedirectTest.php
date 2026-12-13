<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\SocialAccountService;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class OAuthServiceRedirectTest extends TestCase
{
    private OAuthService $oauthService;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.redirect' => 'http://localhost:8000/api/auth/oauth/google/callback',
        ]);

        $this->oauthService = new OAuthService(
            app(SocialAccountService::class)
        );
    }

    public function test_it_generates_redirect_url_and_stores_web_state(): void
    {
        $driver = Mockery::mock();

        $driver->shouldReceive('stateless')
            ->once()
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
            ->andReturn('https://accounts.google.com/oauth/authorize');

        Socialite::shouldReceive('buildProvider')
            ->once()
            ->with(
                \Laravel\Socialite\Two\GoogleProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/oauth/google/callback'
                )
            )
            ->andReturn($driver);

        $challenge = str_repeat('a', 43);

        $result = $this->oauthService->redirect(
            'google',
            'web',
            $challenge
        );

        $this->assertSame(
            'https://accounts.google.com/oauth/authorize',
            $result['url']
        );

        $this->assertSame(
            $this->oauthService->cookieName('google', $result['state']),
            $result['cookie_name']
        );

        $storedState = $this->getStoredState($result['state']);

        $this->assertSame([
            'client_type' => 'web',
            'code_challenge' => $challenge,
        ], $storedState);
    }

    public function test_it_generates_redirect_url_and_stores_mobile_state(): void
    {
        $challenge = str_repeat('a', 43);

        $driver = Mockery::mock();

        $driver->shouldReceive('stateless')
            ->once()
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
            ->andReturn('https://accounts.google.com/oauth/authorize');

        Socialite::shouldReceive('buildProvider')
            ->once()
            ->with(
                \Laravel\Socialite\Two\GoogleProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/oauth/google/callback'
                )
            )
            ->andReturn($driver);

        $result = $this->oauthService->redirect(
            'google',
            'mobile',
            $challenge
        );

        $this->assertSame(
            'https://accounts.google.com/oauth/authorize',
            $result['url']
        );

        $storedState = $this->getStoredState($result['state']);

        $this->assertSame([
            'client_type' => 'mobile',
            'code_challenge' => $challenge,
        ], $storedState);
    }

    public function test_it_rejects_invalid_client_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid OAuth client type.');

        $this->oauthService->redirect('google', 'invalid');
    }

    public function test_it_rejects_mobile_redirect_without_valid_code_challenge(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid OAuth code challenge.');

        $this->oauthService->redirect('google', 'mobile');
    }

    public function test_it_removes_stored_state_when_socialite_redirect_fails(): void
    {
        $generatedState = null;

        $challenge = str_repeat('a', 43);

        $driver = Mockery::mock();

        $driver->shouldReceive('stateless')
            ->once()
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
            ->andThrow(new RuntimeException('Socialite redirect failed'));

        Socialite::shouldReceive('buildProvider')
            ->once()
            ->with(
                \Laravel\Socialite\Two\GoogleProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/oauth/google/callback'
                )
            )
            ->andReturn($driver);

        try {
            $this->oauthService->redirect(
                'google',
                'web',
                $challenge
            );

            $this->fail('Expected Socialite redirect exception was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Socialite redirect failed',
                $exception->getMessage()
            );
        }

        $this->assertNotNull($generatedState);

        // The exact state generated by the service must be removed.
        $this->assertNull(
            $this->getStoredState($generatedState)
        );
    }

    private function getStoredState(string $state): mixed
    {
        return Cache::store('redis')->get(
            $this->stateCacheKey($state)
        );
    }

    private function stateCacheKey(string $state): string
    {
        return 'oauth:states:google:' . hash('sha256', $state);
    }
}

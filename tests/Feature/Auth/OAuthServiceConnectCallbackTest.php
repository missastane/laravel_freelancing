<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\SocialAccountService;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class OAuthServiceConnectCallbackTest extends TestCase
{
    use RefreshDatabase;

    private OAuthService $oauthService;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.connect_redirect' =>
                'http://localhost:8000/api/auth/connected-accounts/google/callback',
        ]);

        $this->oauthService = new OAuthService(
            app(SocialAccountService::class)
        );
    }

    public function test_it_rejects_connect_callback_with_invalid_state(): void
    {
        $result = $this->oauthService->connectCallback(
            provider: 'google',
            returnedState: $this->generateState(),
            cookieState: $this->generateState(),
            providerError: null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(400, $result['code']);
    }

    public function test_it_rejects_login_state_for_connect_callback(): void
    {
        $user = User::factory()->create();

        $state = $this->storeState([
            'client_type' => 'web',
            'code_challenge' => str_repeat('a', 43),
        ]);

        $result = $this->oauthService->connectCallback(
            provider: 'google',
            returnedState: $state,
            cookieState: $state,
            providerError: null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(400, $result['code']);
    }

    public function test_it_rejects_connect_callback_when_user_denies_access(): void
    {
        $user = User::factory()->create();

        $state = $this->storeConnectState($user);

        $result = $this->oauthService->connectCallback(
            provider: 'google',
            returnedState: $state,
            cookieState: $state,
            providerError: 'access_denied'
        );

        $this->assertFalse($result['status']);
        $this->assertSame(400, $result['code']);
        $this->assertSame('web', $result['client_type']);
        $this->assertSame(
            __('errors.oauth_access_denied', ['provider' => 'google']),
            $result['message']
        );
    }

    public function test_it_rejects_connect_callback_when_user_no_longer_exists(): void
    {
        $user = User::factory()->create();

        $state = $this->storeConnectState($user);

        $user->delete();

        $result = $this->oauthService->connectCallback(
            provider: 'google',
            returnedState: $state,
            cookieState: $state,
            providerError: null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(400, $result['code']);
        $this->assertSame('web', $result['client_type']);
    }

    public function test_it_rejects_provider_user_without_id(): void
    {
        $user = User::factory()->create();

        $state = $this->storeConnectState($user);

        $this->mockProviderUser([
            'id' => null,
            'email' => 'user@example.com',
        ]);

        $result = $this->oauthService->connectCallback(
            provider: 'google',
            returnedState: $state,
            cookieState: $state,
            providerError: null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(422, $result['code']);
        $this->assertSame('web', $result['client_type']);
    }

    public function test_it_rejects_account_already_connected_to_another_user(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        app(SocialAccountService::class)->connect($anotherUser, [
            'provider' => 'google',
            'provider_user_id' => 'google-user-123',
        ]);

        $state = $this->storeConnectState($user);

        $this->mockProviderUser([
            'id' => 'google-user-123',
            'email' => 'user@example.com',
        ]);

        $result = $this->oauthService->connectCallback(
            provider: 'google',
            returnedState: $state,
            cookieState: $state,
            providerError: null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(409, $result['code']);
        $this->assertSame('web', $result['client_type']);
        $this->assertSame(
            __('errors.oauth_account_already_connected', [
                'provider' => 'google',
            ]),
            $result['message']
        );
    }

    public function test_it_connects_provider_account_to_current_user(): void
    {
        $user = User::factory()->create();

        $state = $this->storeConnectState($user);

        $this->mockProviderUser([
            'id' => 'google-user-456',
            'email' => ' USER@EXAMPLE.COM ',
            'name' => 'Test User',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        $result = $this->oauthService->connectCallback(
            provider: 'google',
            returnedState: $state,
            cookieState: $state,
            providerError: null
        );

        $this->assertTrue($result['status']);
        $this->assertSame(200, $result['code']);
        $this->assertSame('web', $result['client_type']);
        $this->assertSame('google', $result['data']['provider']);
        $this->assertFalse($result['data']['already_connected']);

        $this->assertDatabaseHas('user_social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-user-456',
            'provider_email' => 'user@example.com',
            'provider_name' => 'Test User',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);
    }

    public function test_it_returns_success_when_account_is_already_connected_to_same_user(): void
    {
        $user = User::factory()->create();

        app(SocialAccountService::class)->connect($user, [
            'provider' => 'google',
            'provider_user_id' => 'google-user-789',
        ]);

        $state = $this->storeConnectState($user);

        $this->mockProviderUser([
            'id' => 'google-user-789',
            'email' => 'user@example.com',
        ]);

        $result = $this->oauthService->connectCallback(
            provider: 'google',
            returnedState: $state,
            cookieState: $state,
            providerError: null
        );

        $this->assertTrue($result['status']);
        $this->assertSame(200, $result['code']);
        $this->assertTrue($result['data']['already_connected']);

        $this->assertDatabaseCount('user_social_accounts', 1);
    }

    public function test_it_returns_error_when_socialite_throws_exception(): void
    {
        $user = User::factory()->create();

        $state = $this->storeConnectState($user);

        $driver = Mockery::mock();

        $driver->shouldReceive('stateless')
            ->once()
            ->andReturnSelf();

        $driver->shouldReceive('user')
            ->once()
            ->andThrow(new RuntimeException('Socialite failed'));

        Socialite::shouldReceive('buildProvider')
            ->once()
            ->with(
                \Laravel\Socialite\Two\GoogleProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/connected-accounts/google/callback'
                )
            )
            ->andReturn($driver);

        $result = $this->oauthService->connectCallback(
            provider: 'google',
            returnedState: $state,
            cookieState: $state,
            providerError: null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(401, $result['code']);
        $this->assertSame('web', $result['client_type']);
    }

    private function mockProviderUser(array $data): void
    {
        $providerUser = Mockery::mock(SocialiteUser::class);

        $providerUser->shouldReceive('getId')
            ->once()
            ->andReturn($data['id']);

        $providerUser->shouldReceive('getEmail')
            ->zeroOrMoreTimes()
            ->andReturn($data['email'] ?? null);

        $providerUser->shouldReceive('getName')
            ->zeroOrMoreTimes()
            ->andReturn($data['name'] ?? 'Test User');

        $providerUser->shouldReceive('getAvatar')
            ->zeroOrMoreTimes()
            ->andReturn($data['avatar'] ?? null);

        $driver = Mockery::mock();

        $driver->shouldReceive('stateless')
            ->once()
            ->andReturnSelf();

        $driver->shouldReceive('user')
            ->once()
            ->andReturn($providerUser);

        Socialite::shouldReceive('buildProvider')
            ->once()
            ->with(
                \Laravel\Socialite\Two\GoogleProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/connected-accounts/google/callback'
                )
            )
            ->andReturn($driver);
    }

    private function storeConnectState(User $user): string
    {
        return $this->storeState([
            'client_type' => 'web',
            'code_challenge' => str_repeat('a', 43),
            'flow' => 'connect',
            'user_id' => $user->id,
        ]);
    }

    private function storeState(array $data): string
    {
        $state = $this->generateState();

        Cache::store('redis')->put(
            $this->stateCacheKey($state),
            $data,
            300
        );

        return $state;
    }

    private function generateState(): string
    {
        return rtrim(
            strtr(base64_encode(random_bytes(32)), '+/', '-_'),
            '='
        );
    }

    private function stateCacheKey(string $state): string
    {
        return 'oauth:states:google:' . hash('sha256', $state);
    }
}
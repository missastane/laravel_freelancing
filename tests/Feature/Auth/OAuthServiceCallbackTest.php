<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\SocialAccountService;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class OAuthServiceCallbackTest extends TestCase
{
    use RefreshDatabase;

    private OAuthService $oauthService;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.redirect' =>
                'http://localhost:8000/api/auth/oauth/google/callback',
        ]);

        $this->oauthService = new OAuthService(
            app(SocialAccountService::class)
        );
    }

    public function test_it_rejects_callback_with_invalid_state(): void
    {
        $result = $this->oauthService->callback(
            'google',
            $this->generateState(),
            $this->generateState(),
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(400, $result['code']);
    }

    public function test_it_rejects_callback_when_user_denies_access(): void
    {
        $state = $this->storeState();

        $result = $this->oauthService->callback(
            'google',
            $state,
            $state,
            'access_denied'
        );

        $this->assertFalse($result['status']);
        $this->assertSame(400, $result['code']);
        $this->assertSame(
            __('errors.oauth_access_denied', ['provider' => 'google']),
            $result['message']
        );
    }

    public function test_it_rejects_provider_user_with_unverified_email(): void
    {
        $state = $this->storeState();

        $this->mockProviderUser([
            'id' => 'google-user-123',
            'email' => 'user@example.com',
            'verified_email' => false,
        ]);

        $result = $this->oauthService->callback(
            'google',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(422, $result['code']);
        $this->assertSame(
            __('errors.oauth_invalid_user_data', ['provider' => 'google']),
            $result['message']
        );
    }

    public function test_it_rejects_provider_user_without_email(): void
    {
        $state = $this->storeState();

        $this->mockProviderUser([
            'id' => 'google-user-123',
            'email' => null,
            'verified_email' => true,
        ]);

        $result = $this->oauthService->callback(
            'google',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(422, $result['code']);
    }

    public function test_it_rejects_provider_user_without_id(): void
    {
        $state = $this->storeState();

        $this->mockProviderUser([
            'id' => null,
            'email' => 'user@example.com',
            'verified_email' => true,
        ]);

        $result = $this->oauthService->callback(
            'google',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(422, $result['code']);
    }

    public function test_it_returns_existing_user_with_connected_google_account(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
        ]);

        app(SocialAccountService::class)->connect($user, [
            'provider' => 'google',
            'provider_user_id' => 'google-user-123',
            'provider_email' => 'user@example.com',
            'provider_name' => 'Test User',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        $state = $this->storeState();

        $this->mockProviderUser([
            'id' => 'google-user-123',
            'email' => 'user@example.com',
            'verified_email' => true,
        ]);

        $result = $this->oauthService->callback(
            'google',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame(200, $result['code']);
        $this->assertSame('existing_account', $result['data']['next_step']);
        $this->assertSame($user->id, $result['data']['user']->id);
        $this->assertSame('web', $result['data']['client_type']);
    }

    public function test_it_connects_google_account_to_existing_user_by_verified_email(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
        ]);

        $state = $this->storeState();

        $this->mockProviderUser([
            'id' => 'google-user-456',
            'email' => ' USER@EXAMPLE.COM ',
            'verified_email' => true,
            'name' => 'Test User',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        $result = $this->oauthService->callback(
            'google',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame('existing_account', $result['data']['next_step']);
        $this->assertSame($user->id, $result['data']['user']->id);

        $this->assertDatabaseHas('user_social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-user-456',
            'provider_email' => 'user@example.com',
            'provider_name' => 'Test User',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);
    }

    public function test_it_verifies_existing_user_email_when_connecting_google_account(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'user@example.com',
        ]);

        $this->assertNull($user->email_verified_at);

        $state = $this->storeState();

        $this->mockProviderUser([
            'id' => 'google-user-789',
            'email' => 'user@example.com',
            'verified_email' => true,
        ]);

        $result = $this->oauthService->callback(
            'google',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);

        $this->assertNotNull(
            $user->fresh()->email_verified_at
        );

        $this->assertDatabaseHas('user_social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-user-789',
        ]);
    }

    public function test_it_creates_registration_token_for_new_user(): void
    {
        $state = $this->storeState();

        $this->mockProviderUser([
            'id' => 'google-new-user',
            'email' => 'newuser@example.com',
            'verified_email' => true,
            'name' => 'New User',
            'avatar' => 'https://example.com/new-avatar.jpg',
        ]);

        $result = $this->oauthService->callback(
            'google',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame(200, $result['code']);
        $this->assertSame(
            'complete_registration',
            $result['data']['next_step']
        );
        $this->assertSame(600, $result['data']['expires_in']);
        $this->assertSame('web', $result['data']['client_type']);

        $this->assertIsString($result['data']['registration_token']);

        $registrationData = $this->oauthService->consumeRegistrationToken(
            $result['data']['registration_token']
        );

        $this->assertSame([
            'provider' => 'google',
            'provider_user_id' => 'google-new-user',
            'email' => 'newuser@example.com',
            'name' => 'New User',
            'avatar' => 'https://example.com/new-avatar.jpg',
            'email_verified' => true,
            'client_type' => 'web',
        ], $registrationData);

        $this->assertNull(
            $this->oauthService->consumeRegistrationToken(
                $result['data']['registration_token']
            )
        );
    }

    public function test_it_returns_error_when_socialite_throws_exception(): void
    {
        $state = $this->storeState();

        $driver = Mockery::mock();

        $driver->shouldReceive('stateless')
            ->once()
            ->andReturnSelf();

        $driver->shouldReceive('user')
            ->once()
            ->andThrow(new RuntimeException('Socialite failed'));

        \Laravel\Socialite\Facades\Socialite::shouldReceive('buildProvider')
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

        $result = $this->oauthService->callback(
            'google',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(401, $result['code']);
        $this->assertSame(
            __('errors.oauth_failed', ['provider' => 'google']),
            $result['message']
        );
    }

    private function mockProviderUser(array $data): void
    {
        $providerUser = Mockery::mock(SocialiteUser::class);

        $providerUser->shouldReceive('getRaw')
            ->once()
            ->andReturn([
                'verified_email' => $data['verified_email'],
            ]);

        $providerUser->shouldReceive('getId')
            ->once()
            ->andReturn($data['id']);

        $providerUser->shouldReceive('getEmail')
            ->once()
            ->andReturn($data['email']);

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

        \Laravel\Socialite\Facades\Socialite::shouldReceive('buildProvider')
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
    }

    private function storeState(): string
    {
        $state = $this->generateState();
        $challenge = str_repeat('a', 43);

        Cache::store('redis')->put(
            $this->stateCacheKey($state),
            [
                'client_type' => 'web',
                'code_challenge' => $challenge,
            ],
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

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

class OAuthServiceLinkedInCallbackTest extends TestCase
{
    use RefreshDatabase;

    private OAuthService $oauthService;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.linkedin-openid.redirect' =>
                'http://localhost:8000/api/auth/oauth/linkedin-openid/callback',
        ]);

        $this->oauthService = new OAuthService(
            app(SocialAccountService::class)
        );
    }

    public function test_it_uses_verified_linkedin_email_and_profile_data(): void
    {
        $state = $this->storeState();

        $this->mockLinkedInProviderUser([
            'id' => 'linkedin-user-123',
            'email' => 'user@example.com',
            'email_verified' => true,
            'name' => 'LinkedIn User',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        $result = $this->oauthService->callback(
            'linkedin-openid',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame(
            'complete_registration',
            $result['data']['next_step']
        );

        $registrationData = $this->oauthService->consumeRegistrationToken(
            $result['data']['registration_token']
        );

        $this->assertSame('linkedin-openid', $registrationData['provider']);
        $this->assertSame(
            'linkedin-user-123',
            $registrationData['provider_user_id']
        );
        $this->assertSame('user@example.com', $registrationData['email']);
        $this->assertSame('LinkedIn User', $registrationData['name']);
        $this->assertSame(
            'https://example.com/avatar.jpg',
            $registrationData['avatar']
        );
        $this->assertTrue($registrationData['email_verified']);
    }

    public function test_it_rejects_linkedin_user_without_verified_email(): void
    {
        $state = $this->storeState();

        $this->mockLinkedInProviderUser([
            'id' => 'linkedin-user-123',
            'email' => 'user@example.com',
            'email_verified' => false,
        ]);

        $result = $this->oauthService->callback(
            'linkedin-openid',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(422, $result['code']);
        $this->assertSame(
            __('errors.oauth_invalid_user_data', [
                'provider' => 'linkedin-openid',
            ]),
            $result['message']
        );
    }

    public function test_it_rejects_linkedin_user_without_email(): void
    {
        $state = $this->storeState();

        $this->mockLinkedInProviderUser([
            'id' => 'linkedin-user-123',
            'email' => null,
            'email_verified' => true,
        ]);

        $result = $this->oauthService->callback(
            'linkedin-openid',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(422, $result['code']);
        $this->assertSame(
            __('errors.oauth_invalid_user_data', [
                'provider' => 'linkedin-openid',
            ]),
            $result['message']
        );
    }

    public function test_it_returns_existing_user_with_connected_linkedin_account(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
        ]);

        app(SocialAccountService::class)->connect($user, [
            'provider' => 'linkedin-openid',
            'provider_user_id' => 'linkedin-user-123',
            'provider_email' => 'user@example.com',
            'provider_name' => 'LinkedIn User',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        $state = $this->storeState();

        $this->mockLinkedInProviderUser([
            'id' => 'linkedin-user-123',
            'email' => 'user@example.com',
            'email_verified' => true,
        ]);

        $result = $this->oauthService->callback(
            'linkedin-openid',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame(
            'existing_account',
            $result['data']['next_step']
        );
        $this->assertSame($user->id, $result['data']['user']->id);
        $this->assertSame('web', $result['data']['client_type']);
    }

    public function test_it_connects_linkedin_account_to_existing_user_by_verified_email(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
        ]);

        $state = $this->storeState();

        $this->mockLinkedInProviderUser([
            'id' => 'linkedin-user-456',
            'email' => ' USER@EXAMPLE.COM ',
            'email_verified' => true,
        ]);

        $result = $this->oauthService->callback(
            'linkedin-openid',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame(
            'existing_account',
            $result['data']['next_step']
        );
        $this->assertSame($user->id, $result['data']['user']->id);

        $this->assertDatabaseHas('user_social_accounts', [
            'user_id' => $user->id,
            'provider' => 'linkedin-openid',
            'provider_user_id' => 'linkedin-user-456',
            'provider_email' => 'user@example.com',
        ]);
    }

    public function test_it_creates_registration_token_for_new_linkedin_user(): void
    {
        $state = $this->storeState();

        $this->mockLinkedInProviderUser([
            'id' => 'linkedin-new-user',
            'email' => 'newuser@example.com',
            'email_verified' => true,
            'name' => 'New LinkedIn User',
            'avatar' => 'https://example.com/new-avatar.jpg',
        ]);

        $result = $this->oauthService->callback(
            'linkedin-openid',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame(
            'complete_registration',
            $result['data']['next_step']
        );
        $this->assertSame(600, $result['data']['expires_in']);

        $registrationToken = $result['data']['registration_token'];

        $registrationData = $this->oauthService->consumeRegistrationToken(
            $registrationToken
        );

        $this->assertSame([
            'provider' => 'linkedin-openid',
            'provider_user_id' => 'linkedin-new-user',
            'email' => 'newuser@example.com',
            'name' => 'New LinkedIn User',
            'avatar' => 'https://example.com/new-avatar.jpg',
            'email_verified' => true,
            'client_type' => 'web',
        ], $registrationData);

        $this->assertNull(
            $this->oauthService->consumeRegistrationToken(
                $registrationToken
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

        Socialite::shouldReceive('buildProvider')
            ->once()
            ->with(
                \Laravel\Socialite\Two\LinkedInOpenIdProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/oauth/linkedin-openid/callback'
                )
            )
            ->andReturn($driver);

        $result = $this->oauthService->callback(
            'linkedin-openid',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(401, $result['code']);
        $this->assertSame(
            __('errors.oauth_failed', [
                'provider' => 'linkedin-openid',
            ]),
            $result['message']
        );
    }

    private function mockLinkedInProviderUser(array $data): void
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
            ->andReturn($data['name'] ?? 'LinkedIn User');

        $providerUser->shouldReceive('getNickname')
            ->zeroOrMoreTimes()
            ->andReturn(null);

        $providerUser->shouldReceive('getAvatar')
            ->zeroOrMoreTimes()
            ->andReturn($data['avatar'] ?? null);

        $providerUser->shouldReceive('getRaw')
            ->zeroOrMoreTimes()
            ->andReturn([
                'email' => $data['email'] ?? null,
                'email_verified' => $data['email_verified'] ?? false,
            ]);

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
                \Laravel\Socialite\Two\LinkedInOpenIdProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/oauth/linkedin-openid/callback'
                )
            )
            ->andReturn($driver);
    }

    private function storeState(): string
    {
        $state = $this->generateState();

        Cache::store('redis')->put(
            $this->stateCacheKey($state),
            [
                'client_type' => 'web',
                'code_challenge' => str_repeat('a', 43),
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
        return 'oauth:states:linkedin-openid:' . hash('sha256', $state);
    }
}

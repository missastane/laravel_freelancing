<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\SocialAccountService;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class OAuthServiceGitHubCallbackTest extends TestCase
{
    use RefreshDatabase;

    private OAuthService $oauthService;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.github.redirect' =>
                'http://localhost:8000/api/auth/oauth/github/callback',
        ]);

        $this->oauthService = new OAuthService(
            app(SocialAccountService::class)
        );
    }

    public function test_it_uses_primary_verified_github_email(): void
    {
        $state = $this->storeState();

        Http::fake([
            'api.github.com/user/emails' => Http::response([
                [
                    'email' => 'secondary@example.com',
                    'primary' => false,
                    'verified' => true,
                ],
                [
                    'email' => 'primary@example.com',
                    'primary' => true,
                    'verified' => true,
                ],
            ]),
        ]);

        $this->mockGitHubProviderUser([
            'id' => 'github-user-123',
            'email' => 'profile@example.com',
            'name' => 'GitHub User',
            'avatar' => 'https://example.com/avatar.jpg',
            'token' => 'github-access-token',
        ]);

        $result = $this->oauthService->callback(
            'github',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame('complete_registration', $result['data']['next_step']);

        $registrationData = $this->oauthService->consumeRegistrationToken(
            $result['data']['registration_token']
        );

        $this->assertSame('github', $registrationData['provider']);
        $this->assertSame('github-user-123', $registrationData['provider_user_id']);
        $this->assertSame('primary@example.com', $registrationData['email']);
        $this->assertSame('GitHub User', $registrationData['name']);
        $this->assertSame(
            'https://example.com/avatar.jpg',
            $registrationData['avatar']
        );
    }

    public function test_it_rejects_github_user_without_primary_verified_email(): void
    {
        $state = $this->storeState();

        Http::fake([
            'api.github.com/user/emails' => Http::response([
                [
                    'email' => 'user@example.com',
                    'primary' => true,
                    'verified' => false,
                ],
            ]),
        ]);

        $this->mockGitHubProviderUser([
            'id' => 'github-user-123',
            'email' => 'user@example.com',
            'token' => 'github-access-token',
        ]);

        $result = $this->oauthService->callback(
            'github',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(422, $result['code']);
        $this->assertSame(
            __('errors.oauth_invalid_user_data', ['provider' => 'github']),
            $result['message']
        );
    }

    public function test_it_returns_error_when_github_email_request_fails(): void
    {
        $state = $this->storeState();

        Http::fake([
            'api.github.com/user/emails' => Http::response([], 500),
        ]);

        $this->mockGitHubProviderUser([
            'id' => 'github-user-123',
            'email' => 'user@example.com',
            'token' => 'github-access-token',
        ]);

        $result = $this->oauthService->callback(
            'github',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(401, $result['code']);
        $this->assertSame(
            __('errors.oauth_failed', ['provider' => 'github']),
            $result['message']
        );
    }

    public function test_it_returns_existing_user_with_connected_github_account(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
        ]);

        app(SocialAccountService::class)->connect($user, [
            'provider' => 'github',
            'provider_user_id' => 'github-user-123',
            'provider_email' => 'user@example.com',
            'provider_name' => 'GitHub User',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        $state = $this->storeState();

        Http::fake([
            'api.github.com/user/emails' => Http::response([
                [
                    'email' => 'user@example.com',
                    'primary' => true,
                    'verified' => true,
                ],
            ]),
        ]);

        $this->mockGitHubProviderUser([
            'id' => 'github-user-123',
            'email' => 'user@example.com',
            'token' => 'github-access-token',
        ]);

        $result = $this->oauthService->callback(
            'github',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame('existing_account', $result['data']['next_step']);
        $this->assertSame($user->id, $result['data']['user']->id);
        $this->assertSame('web', $result['data']['client_type']);
    }

    public function test_it_connects_github_account_to_existing_user_by_verified_email(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
        ]);

        $state = $this->storeState();

        Http::fake([
            'api.github.com/user/emails' => Http::response([
                [
                    'email' => ' USER@EXAMPLE.COM ',
                    'primary' => true,
                    'verified' => true,
                ],
            ]),
        ]);

        $this->mockGitHubProviderUser([
            'id' => 'github-user-456',
            'email' => 'profile@example.com',
            'token' => 'github-access-token',
        ]);

        $result = $this->oauthService->callback(
            'github',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame('existing_account', $result['data']['next_step']);
        $this->assertSame($user->id, $result['data']['user']->id);

        $this->assertDatabaseHas('user_social_accounts', [
            'user_id' => $user->id,
            'provider' => 'github',
            'provider_user_id' => 'github-user-456',
            'provider_email' => 'user@example.com',
        ]);
    }

    public function test_it_creates_registration_token_for_new_github_user(): void
    {
        $state = $this->storeState();

        Http::fake([
            'api.github.com/user/emails' => Http::response([
                [
                    'email' => 'newuser@example.com',
                    'primary' => true,
                    'verified' => true,
                ],
            ]),
        ]);

        $this->mockGitHubProviderUser([
            'id' => 'github-new-user',
            'email' => 'newuser@example.com',
            'name' => 'New GitHub User',
            'avatar' => 'https://example.com/new-avatar.jpg',
            'token' => 'github-access-token',
        ]);

        $result = $this->oauthService->callback(
            'github',
            $state,
            $state,
            null
        );

        $this->assertTrue($result['status']);
        $this->assertSame('complete_registration', $result['data']['next_step']);
        $this->assertSame(600, $result['data']['expires_in']);

        $registrationData = $this->oauthService->consumeRegistrationToken(
            $result['data']['registration_token']
        );

        $this->assertSame([
            'provider' => 'github',
            'provider_user_id' => 'github-new-user',
            'email' => 'newuser@example.com',
            'name' => 'New GitHub User',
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
                \Laravel\Socialite\Two\GithubProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/oauth/github/callback'
                )
            )
            ->andReturn($driver);

        $result = $this->oauthService->callback(
            'github',
            $state,
            $state,
            null
        );

        $this->assertFalse($result['status']);
        $this->assertSame(401, $result['code']);
        $this->assertSame(
            __('errors.oauth_failed', ['provider' => 'github']),
            $result['message']
        );
    }

    private function mockGitHubProviderUser(array $data): void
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
            ->andReturn($data['name'] ?? 'GitHub User');

        $providerUser->shouldReceive('getNickname')
            ->zeroOrMoreTimes()
            ->andReturn('github-user');

        $providerUser->shouldReceive('getAvatar')
            ->zeroOrMoreTimes()
            ->andReturn($data['avatar'] ?? null);

        data_set($providerUser, 'token', $data['token']);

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
                \Laravel\Socialite\Two\GithubProvider::class,
                Mockery::on(
                    fn(array $config) =>
                        $config['redirect'] ===
                        'http://localhost:8000/api/auth/oauth/github/callback'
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
        return 'oauth:states:github:' . hash('sha256', $state);
    }
}

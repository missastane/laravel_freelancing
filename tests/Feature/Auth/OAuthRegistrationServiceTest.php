<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\SocialAccountService;
use App\Http\Services\User\UserService;
use App\Models\Payment\Wallet;
use App\Models\User\Role;
use App\Models\User\User;
use App\Models\User\UserSocialAccount;
use App\Repositories\Contracts\Payment\WalletRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class OAuthRegistrationServiceTest extends TestCase
{
    use RefreshDatabase;
    public function test_it_rejects_invalid_role_before_consuming_registration_token(): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService
            ->shouldNotReceive('consumeRegistrationToken');

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = app(UserService::class);

        try {
            $userService->registerOAuthUser('valid-registration-token', 3);

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('role', $exception->errors());
            $this->assertSame(
                [__('errors.oauth_invalid_role')],
                $exception->errors()['role']
            );
        }
    }

    public function test_it_rejects_invalid_or_expired_registration_token(): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService
            ->shouldReceive('consumeRegistrationToken')
            ->once()
            ->with('expired-registration-token')
            ->andReturn(null);

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = app(UserService::class);
        $userCount = User::count();

        try {
            $userService->registerOAuthUser('expired-registration-token', 2);

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'registration_token',
                $exception->errors()
            );

            $this->assertSame(
                [__('errors.oauth_registration_token_invalid')],
                $exception->errors()['registration_token']
            );
        }

        $this->assertDatabaseCount('users', $userCount);
    }

    public function test_it_rejects_registration_when_email_already_exists(): void
    {
        $existingUser = User::factory()->create([
            'email' => 'existing-' . Str::uuid() . '@example.com',
        ]);

        $userCount = User::count();

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService
            ->shouldReceive('consumeRegistrationToken')
            ->once()
            ->with('valid-registration-token')
            ->andReturn([
                'provider' => 'google',
                'provider_user_id' => 'google-123',
                'email' => $existingUser->email,
                'name' => 'Existing User',
                'avatar' => 'https://example.com/avatar.jpg',
            ]);

        $socialAccountService = Mockery::mock(SocialAccountService::class);

        $socialAccountService
            ->shouldNotReceive('findByProviderIdentity');

        $this->app->instance(OAuthService::class, $oauthService);
        $this->app->instance(SocialAccountService::class, $socialAccountService);

        $userService = app(UserService::class);

        try {
            $userService->registerOAuthUser('valid-registration-token', 2);

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());

            $this->assertSame(
                [__('errors.oauth_email_already_registered')],
                $exception->errors()['email']
            );
        }

        $this->assertSame($userCount, User::count());
    }

    public function test_it_rejects_registration_when_social_identity_already_connected(): void
    {
        $existingUser = User::factory()->create();

        $userCount = User::count();

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService
            ->shouldReceive('consumeRegistrationToken')
            ->once()
            ->with('valid-registration-token')
            ->andReturn([
                'provider' => 'google',
                'provider_user_id' => 'google-123',
                'email' => 'new@example.com',
                'name' => 'New User',
                'avatar' => 'https://example.com/avatar.jpg',
            ]);

        $socialAccountService = Mockery::mock(SocialAccountService::class);

        $socialAccountService
            ->shouldReceive('findByProviderIdentity')
            ->once()
            ->with('google', 'google-123')
            ->andReturn(
                new UserSocialAccount([
                    'user_id' => $existingUser->id,
                    'provider' => 'google',
                    'provider_user_id' => 'google-123',
                ])
            );

        $socialAccountService->shouldNotReceive('connect');

        $this->app->instance(OAuthService::class, $oauthService);
        $this->app->instance(SocialAccountService::class, $socialAccountService);

        $userService = app(UserService::class);

        try {
            $userService->registerOAuthUser('valid-registration-token', 2);

            $this->fail('Expected validation exception was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'registration_token',
                $exception->errors()
            );

            $this->assertSame(
                [__('errors.oauth_account_already_connected', ['provider' => ''])],
                $exception->errors()['registration_token']
            );
        }

        $this->assertSame($userCount, User::count());
    }

    public function test_it_registers_oauth_employer_successfully(): void
    {
        $userCount = User::count();

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService
            ->shouldReceive('consumeRegistrationToken')
            ->once()
            ->with('valid-registration-token')
            ->andReturn([
                'provider' => 'google',
                'provider_user_id' => 'google-employer-123',
                'email' => 'employer@example.com',
                'name' => 'Test Employer',
                'avatar' => 'https://example.com/avatar.jpg',
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = app(UserService::class);

        $user = $userService->registerOAuthUser(
            'valid-registration-token',
            1
        );

        $this->assertInstanceOf(User::class, $user);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'employer@example.com',
            'active_role' => 'employer',
            'user_type' => 1,
        ]);

        $this->assertNotNull($user->email_verified_at);

        $this->assertTrue($user->hasRole('employer', 'api'));

        $this->assertDatabaseHas('roles', [
            'name' => 'employer',
            'guard_name' => 'api',
        ]);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 0,
            'locked_balance' => 0,
            'currency' => 1,
        ]);

        $this->assertDatabaseHas('user_social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-employer-123',
            'provider_email' => 'employer@example.com',
            'provider_name' => 'Test Employer',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        $this->assertSame($userCount + 1, User::count());
    }

    public function test_it_registers_oauth_freelancer_successfully(): void
    {
        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService
            ->shouldReceive('consumeRegistrationToken')
            ->once()
            ->with('valid-freelancer-token')
            ->andReturn([
                'provider' => 'google',
                'provider_user_id' => 'google-freelancer-123',
                'email' => 'freelancer-' . Str::uuid() . '@example.com',
                'name' => 'Test Freelancer',
                'avatar' => 'https://example.com/avatar.jpg',
            ]);

        $this->app->instance(OAuthService::class, $oauthService);

        $userService = app(UserService::class);

        $user = $userService->registerOAuthUser(
            'valid-freelancer-token',
            2
        );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'active_role' => 'freelancer',
            'user_type' => 1,
        ]);

        $this->assertNotNull($user->email_verified_at);

        $this->assertTrue($user->hasRole('freelancer', 'api'));

        $this->assertDatabaseHas('roles', [
            'name' => 'freelancer',
            'guard_name' => 'api',
        ]);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 0,
            'locked_balance' => 0,
            'currency' => 1,
        ]);

        $this->assertDatabaseHas('user_social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-freelancer-123',
        ]);
    }

    public function test_it_consumes_registration_token_only_once(): void
    {
        $oauthService = app(OAuthService::class);

        $token = Str::random(64);

        $key = 'oauth:registration:' . hash('sha256', $token);

        Cache::store('redis')->put($key, [
            'provider' => 'google',
            'provider_user_id' => 'google-one-time-123',
            'email' => 'one-time@example.com',
            'name' => 'One Time User',
            'avatar' => null,
            'email_verified' => true,
            'client_type' => 'web',
        ], 600);

        $firstResult = $oauthService->consumeRegistrationToken($token);

        $this->assertIsArray($firstResult);
        $this->assertSame('google', $firstResult['provider']);
        $this->assertSame('google-one-time-123', $firstResult['provider_user_id']);

        $this->assertNull(
            $oauthService->consumeRegistrationToken($token)
        );

        $this->assertFalse(
            Cache::store('redis')->has($key)
        );
    }

    public function test_it_rolls_back_registration_when_wallet_creation_fails(): void
    {
        $userCount = User::count();
        $roleCount = Role::count();
        $walletCount = Wallet::count();
        $socialAccountCount = UserSocialAccount::count();

        $oauthService = Mockery::mock(OAuthService::class);

        $oauthService
            ->shouldReceive('consumeRegistrationToken')
            ->once()
            ->with('wallet-failure-token')
            ->andReturn([
                'provider' => 'google',
                'provider_user_id' => 'google-wallet-failure-123',
                'email' => 'rollback-' . Str::uuid() . '@example.com',
                'name' => 'Rollback User',
                'avatar' => null,
            ]);

        $walletRepository = Mockery::mock(WalletRepositoryInterface::class);

        $walletRepository
            ->shouldReceive('create')
            ->once()
            ->andThrow(new RuntimeException('Wallet creation failed.'));

        $socialAccountService = Mockery::mock(SocialAccountService::class);

        $socialAccountService
            ->shouldReceive('findByProviderIdentity')
            ->once()
            ->with('google', 'google-wallet-failure-123')
            ->andReturn(null);

        $socialAccountService->shouldNotReceive('connect');

        $this->app->instance(OAuthService::class, $oauthService);
        $this->app->instance(
            WalletRepositoryInterface::class,
            $walletRepository
        );
        $this->app->instance(
            SocialAccountService::class,
            $socialAccountService
        );

        $userService = app(UserService::class);

        try {
            $userService->registerOAuthUser('wallet-failure-token', 1);

            $this->fail('Expected wallet creation exception was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Wallet creation failed.',
                $exception->getMessage()
            );
        }

        $this->assertSame($userCount, User::count());
        $this->assertSame($roleCount, Role::count());
        $this->assertSame($walletCount, Wallet::count());
        $this->assertSame($socialAccountCount, UserSocialAccount::count());
    }
}
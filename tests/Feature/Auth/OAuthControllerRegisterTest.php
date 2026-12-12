<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthMobileHandoffService;
use App\Http\Services\User\UserService;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class OAuthControllerRegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_registers_and_authenticates_web_user(): void
    {
        $user = User::factory()->create();

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('registerOAuthUser')
            ->once()
            ->with('valid-registration-token', 2)
            ->andReturn($user);

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->with(
                $user,
                Mockery::on(
                    fn(array $data) =>
                        $data['client_type'] === 'web' &&
                        $data['remember_me'] === false &&
                        $data['trusted_device_token'] === null
                )
            )
            ->andReturn([
                'status' => true,
                'message' => 'Registration successful.',
                'code' => 200,
                'data' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                    'requires_two_factor' => false,
                ],
            ]);

        $this->app->instance(UserService::class, $userService);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            Mockery::mock(OAuthMobileHandoffService::class)
        );

        $response = $this->postJson('/api/auth/oauth/register', [
            'registration_token' => 'valid-registration-token',
            'role' => 2,
            'client_type' => 'web',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.access_token', 'test-access-token');

        $cookies = collect($response->headers->getCookies());

        $refreshCookie = $cookies->first(
            fn($cookie) => $cookie->getName() === 'refresh_token'
        );

        $this->assertNotNull($refreshCookie);
        $this->assertTrue($refreshCookie->isHttpOnly());

        $this->assertNotContains(
            'refresh_token',
            $response->json()
        );
    }

    public function test_it_registers_and_authenticates_mobile_user(): void
    {
        $user = User::factory()->create();

        $trustedDeviceToken = 'mobile-trusted-device-token';

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('registerOAuthUser')
            ->once()
            ->with('valid-registration-token', 1)
            ->andReturn($user);

        $receivedData = null;

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->with(
                $user,
                Mockery::on(function (array $data) use (&$receivedData) {
                    $receivedData = $data;

                    return true;
                })
            )
            ->andReturn([
                'status' => true,
                'message' => 'Registration successful.',
                'code' => 200,
                'data' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                    'requires_two_factor' => false,
                ],
            ]);

        $this->app->instance(UserService::class, $userService);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            Mockery::mock(OAuthMobileHandoffService::class)
        );

        $response = $this->postJson('/api/auth/oauth/register', [
            'registration_token' => 'valid-registration-token',
            'role' => 1,
            'client_type' => 'mobile',
            'trusted_device_token' => $trustedDeviceToken,
        ]);

        $this->assertSame(
            $trustedDeviceToken,
            $receivedData['trusted_device_token'] ?? null
        );

        $this->assertSame('mobile', $receivedData['client_type']);
        $this->assertFalse($receivedData['remember_me']);

        $response->assertOk()
            ->assertJsonPath('data.access_token', 'test-access-token')
            ->assertJsonPath('data.refresh_token', 'test-refresh-token');

        $cookies = collect($response->headers->getCookies());

        $this->assertNull(
            $cookies->first(
                fn($cookie) => $cookie->getName() === 'refresh_token'
            )
        );
    }

    public function test_it_returns_two_factor_challenge_after_registration(): void
    {
        $user = User::factory()->create();

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('registerOAuthUser')
            ->once()
            ->with('valid-registration-token', 2)
            ->andReturn($user);

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->andReturn([
                'status' => true,
                'message' => 'Two-factor authentication required.',
                'code' => 200,
                'data' => [
                    'requires_two_factor' => true,
                    'challenge_token' => 'test-challenge-token',
                    'expires_in' => 300,
                ],
            ]);

        $this->app->instance(UserService::class, $userService);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            Mockery::mock(OAuthMobileHandoffService::class)
        );

        $response = $this->postJson('/api/auth/oauth/register', [
            'registration_token' => 'valid-registration-token',
            'role' => 2,
            'client_type' => 'web',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.requires_two_factor', true)
            ->assertJsonPath('data.challenge_token', 'test-challenge-token')
            ->assertJsonPath('data.expires_in', 300);

        $cookies = collect($response->headers->getCookies());

        $this->assertNull(
            $cookies->first(
                fn($cookie) => $cookie->getName() === 'refresh_token'
            )
        );

        $this->assertNull(
            $cookies->first(
                fn($cookie) => $cookie->getName() === 'XSRF-TOKEN'
            )
        );
    }

    public function test_it_returns_authentication_error_after_registration(): void
    {
        $user = User::factory()->create();

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('registerOAuthUser')
            ->once()
            ->with('valid-registration-token', 2)
            ->andReturn($user);

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->andReturn([
                'status' => false,
                'message' => 'Your account is blocked.',
                'code' => 403,
            ]);

        $this->app->instance(UserService::class, $userService);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            Mockery::mock(OAuthMobileHandoffService::class)
        );

        $response = $this->postJson('/api/auth/oauth/register', [
            'registration_token' => 'valid-registration-token',
            'role' => 2,
            'client_type' => 'web',
        ]);

        $response->assertStatus(403);

        $cookies = collect($response->headers->getCookies());

        $this->assertNull(
            $cookies->first(
                fn($cookie) => $cookie->getName() === 'refresh_token'
            )
        );

        $this->assertNull(
            $cookies->first(
                fn($cookie) => $cookie->getName() === 'XSRF-TOKEN'
            )
        );
    }

    public function test_it_validates_oauth_registration_request(): void
    {
        $response = $this->postJson('/api/auth/oauth/register', [
            'role' => 2,
            'client_type' => 'web',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['registration_token']);

        $response = $this->postJson('/api/auth/oauth/register', [
            'registration_token' => 'valid-registration-token',
            'role' => 3,
            'client_type' => 'web',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        $response = $this->postJson('/api/auth/oauth/register', [
            'registration_token' => 'valid-registration-token',
            'role' => 2,
            'client_type' => 'desktop',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['client_type']);
    }

    public function test_it_passes_trusted_device_cookie_during_web_registration(): void
    {
        $user = User::factory()->create();

        $trustedDeviceToken = 'existing-trusted-device-token';

        $userService = Mockery::mock(UserService::class);

        $userService->shouldReceive('registerOAuthUser')
            ->once()
            ->with('valid-registration-token', 2)
            ->andReturn($user);

        $receivedData = null;

        $userService->shouldReceive('authenticateUser')
            ->once()
            ->with(
                $user,
                Mockery::on(function (array $data) use (&$receivedData) {
                    $receivedData = $data;

                    return true;
                })
            )
            ->andReturn([
                'status' => true,
                'message' => 'Registration successful.',
                'code' => 200,
                'data' => [
                    'access_token' => 'test-access-token',
                    'refresh_token' => 'test-refresh-token',
                    'requires_two_factor' => false,
                ],
            ]);

        $this->app->instance(UserService::class, $userService);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            Mockery::mock(OAuthMobileHandoffService::class)
        );

        $response = $this->call(
            'POST',
            '/api/auth/oauth/register',
            [
                'registration_token' => 'valid-registration-token',
                'role' => 2,
                'client_type' => 'web',
            ],
            [
                'trusted_device' => $trustedDeviceToken,
            ],
            [],
            [
                'HTTP_ACCEPT' => 'application/json',
            ]
        );

        $this->assertSame(
            $trustedDeviceToken,
            $receivedData['trusted_device_token'] ?? null
        );

        $this->assertSame('web', $receivedData['client_type']);
        $this->assertFalse($receivedData['remember_me']);

        $response->assertOk()
            ->assertJsonPath('data.access_token', 'test-access-token');
    }


}

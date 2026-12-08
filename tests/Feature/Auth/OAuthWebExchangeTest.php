<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthMobileHandoffService;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class OAuthWebExchangeTest extends TestCase
{
    private const ENDPOINT = '/api/auth/oauth/web/exchange';

    private function mockHandoffService(callable $expectations): void
    {
        $mock = Mockery::mock(OAuthMobileHandoffService::class);

        $expectations($mock);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            $mock
        );
    }
    public function test_it_returns_registration_data_with_valid_handoff_code(): void
    {
        $payload = [
            'next_step' => 'complete_registration',
            'registration_token' => 'test-registration-token',
            'expires_in' => 600,
            'client_type' => 'web',
        ];

        $this->mockHandoffService(function (MockInterface $mock) use ($payload) {
            $mock->shouldReceive('consume')
                ->once()
                ->with(str_repeat('a', 43), str_repeat('b', 43))
                ->andReturn($payload);
        });

        $response = $this->postJson(self::ENDPOINT, [
            'code' => str_repeat('a', 43),
            'code_verifier' => str_repeat('b', 43),
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.next_step', 'complete_registration')
            ->assertJsonPath('data.registration_token', 'test-registration-token')
            ->assertJsonPath('data.expires_in', 600)
            ->assertCookieMissing('refresh_token')
            ->assertCookieMissing('XSRF-TOKEN');
    }

    public function test_it_returns_two_factor_challenge_without_authentication_cookies(): void
    {
        $payload = [
            'next_step' => 'two_factor',
            'data' => [
                'requires_two_factor' => true,
                'challenge_token' => 'test-challenge-token',
                'expires_in' => 300,
            ],
            'message' => __('messages.two_factor_required'),
            'code' => 200,
        ];

        $this->mockHandoffService(function (MockInterface $mock) use ($payload) {
            $mock->shouldReceive('consume')
                ->once()
                ->with(str_repeat('a', 43), str_repeat('b', 43))
                ->andReturn($payload);
        });

        $response = $this->postJson(self::ENDPOINT, [
            'code' => str_repeat('a', 43),
            'code_verifier' => str_repeat('b', 43),
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.requires_two_factor', true)
            ->assertJsonPath('data.challenge_token', 'test-challenge-token')
            ->assertCookieMissing('refresh_token')
            ->assertCookieMissing('XSRF-TOKEN');
    }

    public function test_it_authenticates_user_and_sets_web_authentication_cookies(): void
    {
        $payload = [
            'next_step' => 'authenticated',
            'data' => [
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
                'token_type' => 'bearer',
                'expires_in' => 3600,
                'user' => [
                    'id' => 1,
                    'email' => 'test@example.com',
                ],
            ],
            'message' => 'Login successful.',
            'code' => 200,
        ];

        $this->mockHandoffService(function (MockInterface $mock) use ($payload) {
            $mock->shouldReceive('consume')
                ->once()
                ->with(str_repeat('a', 43), str_repeat('b', 43))
                ->andReturn($payload);
        });

        $response = $this->call(
            'POST',
            self::ENDPOINT,
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ],
            json_encode([
                'code' => str_repeat('a', 43),
                'code_verifier' => str_repeat('b', 43),
            ], JSON_THROW_ON_ERROR)
        );

        $response
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.access_token', 'test-access-token')
            ->assertJsonMissingPath('data.refresh_token');

        $cookies = collect($response->headers->getCookies())
            ->keyBy(fn($cookie) => $cookie->getName());

        $this->assertArrayHasKey('refresh_token', $cookies);
        $this->assertArrayHasKey('XSRF-TOKEN', $cookies);

        $this->assertSame(
            'test-refresh-token',
            $cookies['refresh_token']->getValue()
        );

        $this->assertTrue($cookies['refresh_token']->isHttpOnly());
        $this->assertFalse($cookies['XSRF-TOKEN']->isHttpOnly());
    }

    public function test_it_returns_error_when_handoff_code_is_invalid_or_expired(): void
    {
        $this->mockHandoffService(function (MockInterface $mock) {
            $mock->shouldReceive('consume')
                ->once()
                ->with(str_repeat('a', 43), str_repeat('b', 43))
                ->andReturnNull();
        });

        $response = $this->postJson(self::ENDPOINT, [
            'code' => str_repeat('a', 43),
            'code_verifier' => str_repeat('b', 43),
        ]);

        $response
            ->assertBadRequest()
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', __('errors.oauth_invalid_handoff'));
    }

    public function test_it_validates_required_exchange_fields(): void
    {
        $response = $this->postJson(self::ENDPOINT, []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'code',
                'code_verifier',
            ]);
    }

    public function test_it_rejects_invalid_code_format(): void
    {
        $response = $this->postJson(self::ENDPOINT, [
            'code' => 'invalid-code',
            'code_verifier' => str_repeat('b', 43),
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_it_rejects_invalid_code_verifier_format(): void
    {
        $response = $this->postJson(self::ENDPOINT, [
            'code' => str_repeat('a', 43),
            'code_verifier' => 'invalid-verifier',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code_verifier']);
    }



}
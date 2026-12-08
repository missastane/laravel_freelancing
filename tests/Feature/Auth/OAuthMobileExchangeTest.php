<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthMobileHandoffService;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class OAuthMobileExchangeTest extends TestCase
{
    private const ENDPOINT = '/api/auth/oauth/mobile/exchange';

    public function test_it_returns_oauth_result_with_valid_code_and_verifier(): void
    {
        $payload = [
            'next_step' => 'authenticated',
            'data' => [
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
            ],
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
            ->assertJsonPath('data.next_step', 'authenticated')
            ->assertJsonPath('data.data.access_token', 'test-access-token')
            ->assertJsonPath('data.data.refresh_token', 'test-refresh-token');
    }

    public function test_it_returns_error_when_handoff_code_is_invalid_or_expired(): void
    {
        $this->mockHandoffService(function (MockInterface $mock) {
            $mock->shouldReceive('consume')
                ->once()
                ->andReturnNull();
        });

        $response = $this->postJson(self::ENDPOINT, [
            'code' => str_repeat('a', 43),
            'code_verifier' => str_repeat('b', 43),
        ]);

        $response
            ->assertBadRequest()
            ->assertJsonPath('status', false);
    }

    public function test_it_validates_required_exchange_fields(): void
    {
        $response = $this->postJson(self::ENDPOINT, []);

        $response->assertUnprocessable();
    }

    public function test_it_rejects_invalid_code_format(): void
    {
        $response = $this->postJson(self::ENDPOINT, [
            'code' => 'invalid-code',
            'code_verifier' => str_repeat('b', 43),
        ]);

        $response->assertUnprocessable();
    }

    public function test_it_rejects_invalid_code_verifier_format(): void
    {
        $response = $this->postJson(self::ENDPOINT, [
            'code' => str_repeat('a', 43),
            'code_verifier' => 'invalid-verifier',
        ]);

        $response->assertUnprocessable();
    }

    private function mockHandoffService(
        callable $expectations
    ): void {
        $mock = Mockery::mock(OAuthMobileHandoffService::class);

        $expectations($mock);

        $this->app->instance(
            OAuthMobileHandoffService::class,
            $mock
        );
    }
}

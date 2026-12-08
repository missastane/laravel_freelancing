<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthMobileHandoffService;
use Tests\TestCase;

class OAuthMobileHandoffServiceTest extends TestCase
{
    private OAuthMobileHandoffService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(OAuthMobileHandoffService::class);
    }

    public function test_it_creates_and_consumes_handoff_code_with_valid_verifier(): void
    {
        [$verifier, $challenge] = $this->generatePkcePair();

        $payload = [
            'next_step' => 'authenticated',
            'data' => [
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
            ],
        ];

        $code = $this->service->create($payload, $challenge);

        $this->assertIsString($code);
        $this->assertSame(43, strlen($code));

        $result = $this->service->consume($code, $verifier);

        $this->assertSame($payload, $result);
    }

    public function test_it_does_not_consume_code_with_invalid_verifier(): void
    {
        [$verifier, $challenge] = $this->generatePkcePair();

        $code = $this->service->create([
            'next_step' => 'authenticated',
        ], $challenge);

        $result = $this->service->consume(
            $code,
            $this->generateVerifier()
        );

        $this->assertNull($result);

        // The original verifier must still be usable.
        $result = $this->service->consume($code, $verifier);

        $this->assertSame([
            'next_step' => 'authenticated',
        ], $result);
    }

    public function test_it_does_not_allow_consuming_code_more_than_once(): void
    {
        [$verifier, $challenge] = $this->generatePkcePair();

        $payload = [
            'next_step' => 'complete_registration',
            'registration_token' => 'test-registration-token',
        ];

        $code = $this->service->create($payload, $challenge);

        $firstResult = $this->service->consume($code, $verifier);
        $secondResult = $this->service->consume($code, $verifier);

        $this->assertSame($payload, $firstResult);
        $this->assertNull($secondResult);
    }

    public function test_it_returns_null_for_expired_or_unknown_code(): void
    {
        [$verifier] = $this->generatePkcePair();

        $result = $this->service->consume(
            'unknown-handoff-code-123456789012345678901234',
            $verifier
        );

        $this->assertNull($result);
    }

    public function test_it_rejects_invalid_code_challenge(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->create(
            ['next_step' => 'authenticated'],
            'invalid-challenge'
        );
    }

    private function generatePkcePair(): array
    {
        $verifier = $this->generateVerifier();

        $challenge = rtrim(strtr(
            base64_encode(hash('sha256', $verifier, true)),
            '+/',
            '-_'
        ), '=');

        return [$verifier, $challenge];
    }

    private function generateVerifier(): string
    {
        return rtrim(strtr(
            base64_encode(random_bytes(32)),
            '+/',
            '-_'
        ), '=');
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\SocialAccountService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class OAuthServiceStateTest extends TestCase
{
    private OAuthService $oauthService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->oauthService = new OAuthService(
            app(SocialAccountService::class)
        );
    }

    public function test_it_validates_web_state_with_matching_cookie(): void
    {
        $state = $this->generateState();

        $challenge = str_repeat('a', 43);

        $this->storeState($state, [
            'client_type' => 'web',
            'code_challenge' => $challenge,
        ]);

        $result = $this->oauthService->validateState(
            'google',
            $state,
            $state
        );

        $this->assertSame([
            'client_type' => 'web',
            'code_challenge' => $challenge,
        ], $result);
    }

    public function test_it_rejects_web_state_with_mismatched_cookie(): void
    {
        $state = $this->generateState();
        $challenge = str_repeat('a', 43);

        $this->storeState($state, [
            'client_type' => 'web',
            'code_challenge' => $challenge,
        ]);

        $result = $this->oauthService->validateState(
            'google',
            $state,
            $this->generateState()
        );

        $this->assertNull($result);

        // Invalid state must not be consumed.
        $this->assertIsArray($this->getStoredState($state));
    }

    public function test_it_validates_mobile_state_without_cookie(): void
    {
        $state = $this->generateState();
        $challenge = str_repeat('a', 43);

        $this->storeState($state, [
            'client_type' => 'mobile',
            'code_challenge' => $challenge,
        ]);

        $result = $this->oauthService->validateState(
            'google',
            $state,
            null
        );

        $this->assertSame([
            'client_type' => 'mobile',
            'code_challenge' => $challenge,
        ], $result);
    }

    public function test_it_rejects_unknown_or_expired_state(): void
    {
        $result = $this->oauthService->validateState(
            'google',
            $this->generateState(),
            null
        );

        $this->assertNull($result);
    }

    public function test_it_does_not_allow_consuming_state_more_than_once(): void
    {
        $state = $this->generateState();
        $challenge = str_repeat('a', 43);

        $this->storeState($state, [
            'client_type' => 'web',
            'code_challenge' => $challenge,
        ]);

        $firstResult = $this->oauthService->validateState(
            'google',
            $state,
            $state
        );

        $secondResult = $this->oauthService->validateState(
            'google',
            $state,
            $state
        );

        $this->assertIsArray($firstResult);
        $this->assertNull($secondResult);
    }

    public function test_it_rejects_mobile_state_with_invalid_code_challenge(): void
    {
        $state = $this->generateState();

        $this->storeState($state, [
            'client_type' => 'mobile',
            'code_challenge' => 'invalid-challenge',
        ]);

        $result = $this->oauthService->validateState(
            'google',
            $state,
            null
        );

        $this->assertNull($result);

        // Invalid state must not be consumed.
        $this->assertIsArray($this->getStoredState($state));
    }

    private function generateState(): string
    {
        return rtrim(
            strtr(base64_encode(random_bytes(32)), '+/', '-_'),
            '='
        );
    }

    private function storeState(string $state, array $data): void
    {
        Cache::store('redis')->put(
            $this->stateCacheKey($state),
            $data,
            300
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

<?php

namespace Tests\Feature\Notifications;

use App\Events\TwoFactorLoginAttemptsExceeded;
use App\Http\Services\Message\Email\MailViewProvider;
use App\Models\User\User;
use App\Notifications\NewLoginNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SecurityEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_untrusted_device_login_sends_email_and_database_notification(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'password' => bcrypt('123Ss!45678'),
            'email_verified_at' => now(),
        ]);

        $google2fa = app(Google2FA::class);
        $secret = $google2fa->generateSecretKey();

        $user->twoFactorAuth()->create([
            'secret' => $secret,
            'confirmed_at' => now(),
            'setup_expires_at' => null,
            'last_used_at' => null,
        ]);

        // Start login and receive the challenge.
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => '123Ss!45678',
            'client_type' => 'web',
            'remember_me' => true,
        ]);

        $loginResponse->assertStatus(200);

        $challengeToken = $loginResponse->json('data.challenge_token');

        // Complete login using a valid authenticator code.
        $code = $google2fa->getCurrentOtp($secret);

        $response = $this->withHeaders([
            'User-Agent' => 'SecurityEmailTest Browser',
        ])->postJson('/api/auth/two-factor/verify-login', [
                    'challenge_token' => $challengeToken,
                    'code' => $code,
                ]);

        $response->assertStatus(200);

        Mail::assertSent(
            MailViewProvider::class,
            fn(MailViewProvider $mail) =>
                $mail->hasTo($user->email)
        );

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'notifiable_type' => User::class,
        ]);
    }

    public function test_email_service_channel_sends_new_login_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $notification = new NewLoginNotification([
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Browser',
            'client_type' => 'web',
        ]);

        app(\App\Notifications\Channels\EmailServiceChannel::class)
            ->send($user, $notification);

        Mail::assertSent(
            MailViewProvider::class,
            fn(MailViewProvider $mail) =>
                $mail->hasTo($user->email)
                && $mail->details['name'] === $user->user_name
                && $mail->details['device'] === 'Test Browser'
        );
    }

    public function test_new_login_notification_sends_email_through_laravel_notification_pipeline(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $notification = new NewLoginNotification([
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Browser',
            'client_type' => 'web',
        ]);

        $user->notifyNow($notification);

        Mail::assertSent(
            MailViewProvider::class,
            fn(MailViewProvider $mail) =>
                $mail->hasTo($user->email)
                && $mail->details['device'] === 'Test Browser'
        );
    }

    public function test_queued_new_login_notification_sends_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $notification = new NewLoginNotification([
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Browser',
            'client_type' => 'web',
        ]);

        $user->notify($notification);

        Mail::assertSent(
            MailViewProvider::class,
            fn(MailViewProvider $mail) =>
                $mail->hasTo($user->email)
                && $mail->details['device'] === 'Test Browser'
        );
    }

    public function test_five_failed_two_factor_attempts_send_security_email(): void
    {
        Mail::fake();

        config(['cache.stores.redis.driver' => 'array']);
        Cache::purge('redis');

        $user = User::factory()->create([
            'password' => bcrypt('123Ss!45678'),
            'email_verified_at' => now(),
        ]);

        $google2fa = app(Google2FA::class);
        $secret = $google2fa->generateSecretKey();

        $user->twoFactorAuth()->create([
            'secret' => $secret,
            'confirmed_at' => now(),
            'setup_expires_at' => null,
            'last_used_at' => null,
        ]);

        // Start login and receive the challenge.
        $loginResponse = $this->withHeaders([
            'User-Agent' => 'SecurityEmailTest Browser',
        ])->postJson('/api/auth/login', [
                    'email' => $user->email,
                    'password' => '123Ss!45678',
                    'client_type' => 'web',
                    'remember_me' => true,
                ]);

        $loginResponse->assertStatus(200);

        $challengeToken = $loginResponse->json('data.challenge_token');

        // Generate an invalid authenticator code.
        $validCode = $google2fa->getCurrentOtp($secret);
        $invalidCode = $validCode === '000000' ? '000001' : '000000';

        // Submit five invalid codes.
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->postJson('/api/auth/two-factor/verify-login', [
                'challenge_token' => $challengeToken,
                'code' => $invalidCode,
            ]);

            $response->assertStatus(422);
        }

        // Verify that the security email was sent.
        Mail::assertSent(
            MailViewProvider::class,
            function (MailViewProvider $mail) use ($user) {
                $html = $mail->render();

                return $mail->hasTo($user->email)
                    && $mail->details['name'] === $user->user_name
                    && $mail->details['device'] === 'SecurityEmailTest Browser'
                    && str_contains($html, 'SecurityEmailTest Browser');
            }
        );

        Mail::assertSentCount(1);

        // No authenticated session should be created.
        $this->assertDatabaseCount('auth_sessions', 0);
        $this->assertDatabaseCount('refresh_tokens', 0);
    }

    public function test_four_failed_two_factor_attempts_do_not_send_security_email(): void
    {
        Mail::fake();

        config(['cache.stores.redis.driver' => 'array']);
        Cache::purge('redis');

        $user = User::factory()->create([
            'password' => bcrypt('123Ss!45678'),
            'email_verified_at' => now(),
        ]);

        $google2fa = app(Google2FA::class);
        $secret = $google2fa->generateSecretKey();

        $user->twoFactorAuth()->create([
            'secret' => $secret,
            'confirmed_at' => now(),
            'setup_expires_at' => null,
            'last_used_at' => null,
        ]);

        // Start login and receive the challenge.
        $loginResponse = $this->withHeaders([
            'User-Agent' => 'SecurityEmailTest Browser',
        ])->postJson('/api/auth/login', [
                    'email' => $user->email,
                    'password' => '123Ss!45678',
                    'client_type' => 'web',
                    'remember_me' => true,
                ]);

        $loginResponse->assertStatus(200);

        $challengeToken = $loginResponse->json('data.challenge_token');

        // Generate an invalid authenticator code.
        $validCode = $google2fa->getCurrentOtp($secret);
        $invalidCode = $validCode === '000000' ? '000001' : '000000';

        // Submit four invalid codes.
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $response = $this->postJson('/api/auth/two-factor/verify-login', [
                'challenge_token' => $challengeToken,
                'code' => $invalidCode,
            ]);

            $response->assertStatus(422);
        }

        // No security email should be sent before the fifth failed attempt.
        Mail::assertNothingSent();

        // No authenticated session should be created.
        $this->assertDatabaseCount('auth_sessions', 0);
        $this->assertDatabaseCount('refresh_tokens', 0);
    }
}
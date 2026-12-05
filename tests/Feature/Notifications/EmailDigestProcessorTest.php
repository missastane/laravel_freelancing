<?php

namespace Tests\Feature\Notifications;

use App\Http\Services\Message\Email\EmailService;
use App\Http\Services\Message\Email\MailViewProvider;
use App\Http\Services\Notification\EmailDigestProcessor;
use App\Models\User\EmailDigestItem;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class EmailDigestProcessorTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_items_are_sent_in_one_digest_email(): void
    {
        Mail::fake();

        config(['cache.stores.redis.driver' => 'array']);
        Cache::purge('redis');

        Carbon::setTestNow(now()->startOfDay()->addHours(12));

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $user->notificationSettings()->create([
            'in_app_enabled' => true,
            'email_enabled' => true,
            'sms_enabled' => false,
            'push_enabled' => false,
            'quiet_hours_enabled' => false,
            'quiet_hours_start' => '22:00:00',
            'quiet_hours_end' => '08:00:00',
            'timezone' => 'UTC',
            'digest_enabled' => true,
            'digest_cadence' => 'daily',
        ]);

        $items = collect();

        foreach (['First notification', 'Second notification'] as $subject) {
            $items->push(
                $user->emailDigestItems()->create([
                    'notification_type' => 'TestNotification',
                    'category' => 'messages',
                    'subject' => $subject,
                    'message' => 'Test notification message.',
                    'scheduled_at' => now()->subMinute(),
                    'status' => EmailDigestItem::STATUS_PENDING,
                ])
            );
        }

        $processed = app(EmailDigestProcessor::class)->processDueItems();

        $this->assertSame(2, $processed);

        Mail::assertSentCount(1);

        Mail::assertSent(
            MailViewProvider::class,
            function (MailViewProvider $mail) use ($user) {
                return $mail->hasTo($user->email)
                    && $mail->details['items']->count() === 2;
            }
        );

        foreach ($items as $item) {
            $this->assertDatabaseHas('email_digest_items', [
                'id' => $item->id,
                'status' => EmailDigestItem::STATUS_SENT,
            ]);
        }

        $this->assertDatabaseCount('email_digest_items', 2);

        Carbon::setTestNow();
    }

    public function test_due_items_are_sent_individually_when_digest_is_disabled(): void
    {
        Mail::fake();

        config(['cache.stores.redis.driver' => 'array']);
        Cache::purge('redis');

        Carbon::setTestNow(now()->startOfDay()->addHours(12));

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $user->notificationSettings()->create([
            'in_app_enabled' => true,
            'email_enabled' => true,
            'sms_enabled' => false,
            'push_enabled' => false,
            'quiet_hours_enabled' => false,
            'quiet_hours_start' => '22:00:00',
            'quiet_hours_end' => '08:00:00',
            'timezone' => 'UTC',
            'digest_enabled' => false,
            'digest_cadence' => 'daily',
        ]);

        $items = collect();

        foreach (['First notification', 'Second notification'] as $subject) {
            $items->push(
                $user->emailDigestItems()->create([
                    'notification_type' => 'TestNotification',
                    'category' => 'messages',
                    'subject' => $subject,
                    'message' => 'Test notification message.',
                    'scheduled_at' => now()->subMinute(),
                    'status' => EmailDigestItem::STATUS_PENDING,
                ])
            );
        }

        $processed = app(EmailDigestProcessor::class)->processDueItems();

        $this->assertSame(2, $processed);

        Mail::assertSentCount(2);

        Mail::assertSent(
            MailViewProvider::class,
            fn(MailViewProvider $mail) =>
                $mail->hasTo($user->email)
        );

        foreach ($items as $item) {
            $this->assertDatabaseHas('email_digest_items', [
                'id' => $item->id,
                'status' => EmailDigestItem::STATUS_SENT,
            ]);
        }

        Carbon::setTestNow();
    }

    public function test_due_items_are_cancelled_when_email_is_disabled(): void
    {
        Mail::fake();

        config(['cache.stores.redis.driver' => 'array']);
        Cache::purge('redis');

        $user = User::factory()->create();

        $user->notificationSettings()->create([
            'in_app_enabled' => true,
            'email_enabled' => false,
            'sms_enabled' => false,
            'push_enabled' => false,
            'quiet_hours_enabled' => false,
            'quiet_hours_start' => '22:00:00',
            'quiet_hours_end' => '08:00:00',
            'timezone' => 'UTC',
            'digest_enabled' => true,
            'digest_cadence' => 'daily',
        ]);

        $items = collect();

        foreach (['First notification', 'Second notification'] as $subject) {
            $items->push(
                $user->emailDigestItems()->create([
                    'notification_type' => 'TestNotification',
                    'category' => 'messages',
                    'subject' => $subject,
                    'message' => 'Test notification message.',
                    'scheduled_at' => now()->subMinute(),
                    'status' => EmailDigestItem::STATUS_PENDING,
                ])
            );
        }

        $processed = app(EmailDigestProcessor::class)->processDueItems();

        $this->assertSame(2, $processed);

        Mail::assertNothingSent();

        foreach ($items as $item) {
            $this->assertDatabaseHas('email_digest_items', [
                'id' => $item->id,
                'status' => EmailDigestItem::STATUS_CANCELLED,
                'sent_at' => null,
            ]);
        }
    }

    public function test_disabled_categories_are_cancelled_while_enabled_categories_are_sent(): void
    {
        Mail::fake();

        config(['cache.stores.redis.driver' => 'array']);
        Cache::purge('redis');

        $user = User::factory()->create([
            'active_role' => 'freelancer',
        ]);

        $user->notificationSettings()->create([
            'in_app_enabled' => true,
            'email_enabled' => true,
            'sms_enabled' => false,
            'push_enabled' => false,
            'quiet_hours_enabled' => false,
            'quiet_hours_start' => '22:00:00',
            'quiet_hours_end' => '08:00:00',
            'timezone' => 'UTC',
            'digest_enabled' => true,
            'digest_cadence' => 'daily',
        ]);

        $user->notificationCategorySettings()->create([
            'role' => $user->active_role,
            'category' => 'messages',
            'enabled' => false,
        ]);

        $user->notificationCategorySettings()->create([
            'role' => $user->active_role,
            'category' => 'contracts',
            'enabled' => true,
        ]);

        $disabledItem = $user->emailDigestItems()->create([
            'notification_type' => 'TestNotification',
            'category' => 'messages',
            'subject' => 'Disabled category notification',
            'message' => 'This notification should be cancelled.',
            'scheduled_at' => now()->subMinute(),
            'status' => EmailDigestItem::STATUS_PENDING,
        ]);

        $enabledItem = $user->emailDigestItems()->create([
            'notification_type' => 'TestNotification',
            'category' => 'contracts',
            'subject' => 'Enabled category notification',
            'message' => 'This notification should be sent.',
            'scheduled_at' => now()->subMinute(),
            'status' => EmailDigestItem::STATUS_PENDING,
        ]);

        $processed = app(EmailDigestProcessor::class)->processDueItems();

        $this->assertSame(2, $processed);

        Mail::assertSentCount(1);

        $this->assertDatabaseHas('email_digest_items', [
            'id' => $disabledItem->id,
            'status' => EmailDigestItem::STATUS_CANCELLED,
            'sent_at' => null,
        ]);

        $this->assertDatabaseHas('email_digest_items', [
            'id' => $enabledItem->id,
            'status' => EmailDigestItem::STATUS_SENT,
        ]);
    }

    public function test_due_items_are_rescheduled_during_quiet_hours(): void
    {
        Mail::fake();

        config(['cache.stores.redis.driver' => 'array']);
        Cache::purge('redis');

        Carbon::setTestNow(
            Carbon::parse('2026-12-05 12:00:00', 'UTC')
        );

        $user = User::factory()->create([
            'active_role' => 'freelancer',
        ]);

        $user->notificationSettings()->create([
            'in_app_enabled' => true,
            'email_enabled' => true,
            'sms_enabled' => false,
            'push_enabled' => false,
            'quiet_hours_enabled' => true,
            'quiet_hours_start' => '10:00:00',
            'quiet_hours_end' => '14:00:00',
            'timezone' => 'UTC',
            'digest_enabled' => true,
            'digest_cadence' => 'daily',
        ]);

        $items = collect();

        foreach (['First notification', 'Second notification'] as $subject) {
            $items->push(
                $user->emailDigestItems()->create([
                    'notification_type' => 'TestNotification',
                    'category' => 'messages',
                    'subject' => $subject,
                    'message' => 'Test notification message.',
                    'scheduled_at' => now()->subMinute(),
                    'status' => EmailDigestItem::STATUS_PENDING,
                ])
            );
        }

        $processed = app(EmailDigestProcessor::class)->processDueItems();

        $this->assertSame(2, $processed);

        Mail::assertNothingSent();

        $expectedScheduledAt = Carbon::parse(
            '2026-12-05 14:00:00',
            'UTC'
        )->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');

        foreach ($items as $item) {
            $this->assertDatabaseHas('email_digest_items', [
                'id' => $item->id,
                'status' => EmailDigestItem::STATUS_PENDING,
                'scheduled_at' => $expectedScheduledAt,
                'sent_at' => null,
            ]);
        }

        Carbon::setTestNow();
    }

    public function test_due_items_are_marked_as_failed_when_digest_email_sending_fails(): void
    {
        config(['cache.stores.redis.driver' => 'array']);
        Cache::purge('redis');

        Carbon::setTestNow(
            Carbon::parse('2026-12-05 12:00:00', 'UTC')
        );

        $user = User::factory()->create([
            'active_role' => 'freelancer',
        ]);

        $user->notificationSettings()->create([
            'in_app_enabled' => true,
            'email_enabled' => true,
            'sms_enabled' => false,
            'push_enabled' => false,
            'quiet_hours_enabled' => false,
            'quiet_hours_start' => '22:00:00',
            'quiet_hours_end' => '08:00:00',
            'timezone' => 'UTC',
            'digest_enabled' => true,
            'digest_cadence' => 'daily',
        ]);

        $item = $user->emailDigestItems()->create([
            'notification_type' => 'TestNotification',
            'category' => 'messages',
            'subject' => 'Test notification',
            'message' => 'Test notification message.',
            'scheduled_at' => now()->subMinute(),
            'status' => EmailDigestItem::STATUS_PENDING,
        ]);

        $emailService = Mockery::mock(EmailService::class);

        $emailService->shouldReceive('setTo')->once();
        $emailService->shouldReceive('setLocale')->once();
        $emailService->shouldReceive('setTranslatedSubject')->once();
        $emailService->shouldReceive('setDetails')->once();
        $emailService->shouldReceive('setView')->once();

        $emailService->shouldReceive('fire')
            ->once()
            ->andThrow(new RuntimeException('Mail sending failed.'));

        app()->instance(EmailService::class, $emailService);

        $processed = app(EmailDigestProcessor::class)->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('email_digest_items', [
            'id' => $item->id,
            'status' => EmailDigestItem::STATUS_FAILED,
            'sent_at' => null,
        ]);

        Carbon::setTestNow();
    }
}
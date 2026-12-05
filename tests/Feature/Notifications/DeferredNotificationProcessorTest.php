<?php

namespace Tests\Feature\Notifications;

use App\Http\Services\Message\Email\EmailService;
use App\Http\Services\Notification\DeferredNotificationProcessor;
use App\Http\Services\Notification\SubscriptionUsageManagerService;
use App\Http\Services\User\UserNotificationCategorySettingService;
use App\Http\Services\User\UserNotificationSettingService;
use App\Models\User\DeferredNotification;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Mockery;
use RuntimeException;
use Tests\TestCase;
use App\Http\Services\Message\MessageService;
use App\Http\Services\Message\SMS\SmsService;

class DeferredNotificationProcessorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.stores.redis.driver' => 'array']);
        Cache::purge('redis');

        Carbon::setTestNow(
            Carbon::parse('2026-12-05 12:00:00', 'UTC')
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    protected function createUser(
        array $settings = [],
        array $userAttributes = []
    ): User {
        $user = User::factory()->create(array_merge([
            'active_role' => 'freelancer',
            'email_verified_at' => now(),
        ], $userAttributes));

        $user->notificationSettings()->create(array_merge([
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
        ], $settings));

        return $user;
    }

    protected function createDeferredItem(
        User $user,
        array $attributes = []
    ): DeferredNotification {
        return $user->deferredNotifications()->create(array_merge([
            'notification_type' => 'TestNotification',
            'channel' => DeferredNotification::CHANNEL_EMAIL,
            'category' => 'messages',
            'data' => [
                'subject' => 'Test deferred email',
                'lines' => ['Test email message.'],
            ],
            'scheduled_at' => now()->subMinute(),
            'status' => DeferredNotification::STATUS_PENDING,
        ], $attributes));
    }

    protected function mockSubscriptionService(
        bool $canUse = true,
        string $channel = 'email'
    ) {
        $service = Mockery::mock(SubscriptionUsageManagerService::class);

        $service->shouldReceive('canUse')
            ->with($channel)
            ->andReturn($canUse);

        app()->bind(
            SubscriptionUsageManagerService::class,
            fn() => $service
        );

        return $service;
    }

    protected function mockEmailService(
        User $user,
        bool $shouldFail = false
    ) {
        $service = Mockery::mock(EmailService::class);

        $service->shouldReceive('setTo')
            ->once()
            ->with($user->email);

        $service->shouldReceive('setLocale')
            ->once();

        $service->shouldReceive('setSubject')
            ->once()
            ->with('Test deferred email');

        $service->shouldReceive('setDetails')
            ->once()
            ->with(Mockery::on(function ($details) {
                return $details['lines'] === ['Test email message.']
                    && isset($details['userLocale']);
            }));

        $service->shouldReceive('setView')
            ->once()
            ->with('emails.notifications.deferred');

        if ($shouldFail) {
            $service->shouldReceive('fire')
                ->once()
                ->andThrow(new RuntimeException('Mail sending failed.'));
        } else {
            $service->shouldReceive('fire')
                ->once()
                ->andReturn(true);
        }

        app()->instance(EmailService::class, $service);

        return $service;
    }

    protected function mockSmsServices(
        User $user,
        string $message,
        bool $shouldFail = false
    ): void {
        $smsService = Mockery::mock(SmsService::class);

        $smsService->shouldReceive('setFrom')
            ->once()
            ->with(config('sms.otp_from'));

        $smsService->shouldReceive('setTo')
            ->once()
            ->with(['0' . $user->mobile]);

        $smsService->shouldReceive('setText')
            ->once()
            ->with($message);

        $smsService->shouldReceive('setIsFlash')
            ->once()
            ->with(true);

        app()->instance(SmsService::class, $smsService);

        $messageService = Mockery::mock(MessageService::class);

        if ($shouldFail) {
            $messageService->shouldReceive('send')
                ->once()
                ->andThrow(new RuntimeException('SMS sending failed.'));
        } else {
            $messageService->shouldReceive('send')
                ->once()
                ->andReturn(true);
        }

        app()->instance(MessageService::class, $messageService);
    }

    public function test_due_email_is_sent_successfully(): void
    {
        $user = $this->createUser();

        $item = $this->createDeferredItem($user);

        $subscriptionService = $this->mockSubscriptionService();

        $this->assertSame(
            $subscriptionService,
            app()->makeWith(
                SubscriptionUsageManagerService::class,
                ['user' => $user]
            )
        );

        $subscriptionService->shouldReceive('increamentUsage')
            ->with('email')
            ->once();

        $this->mockEmailService($user);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_SENT,
        ]);

        $this->assertNotNull($item->fresh()->sent_at);
    }

    public function test_due_items_are_cancelled_when_email_is_disabled(): void
    {
        $user = $this->createUser([
            'email_enabled' => false,
        ]);

        $item = $this->createDeferredItem($user);

        $this->mockSubscriptionService();

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_CANCELLED,
            'sent_at' => null,
        ]);
    }

    public function test_items_are_cancelled_when_category_is_disabled(): void
    {
        $user = $this->createUser();

        $user->notificationCategorySettings()->create([
            'role' => 'freelancer',
            'category' => 'messages',
            'enabled' => false,
        ]);

        $item = $this->createDeferredItem($user);

        $this->mockSubscriptionService();

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_CANCELLED,
            'sent_at' => null,
        ]);
    }

    public function test_due_items_are_rescheduled_during_quiet_hours(): void
    {
        $user = $this->createUser([
            'quiet_hours_enabled' => true,
            'quiet_hours_start' => '10:00:00',
            'quiet_hours_end' => '14:00:00',
            'timezone' => 'UTC',
        ]);

        $item = $this->createDeferredItem($user);

        $this->mockSubscriptionService();

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $expectedScheduledAt = Carbon::parse(
            '2026-12-05 14:00:00',
            'UTC'
        )->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_PENDING,
            'scheduled_at' => $expectedScheduledAt,
            'sent_at' => null,
        ]);
    }

    public function test_due_items_are_cancelled_when_email_quota_is_unavailable(): void
    {
        $user = $this->createUser();

        $item = $this->createDeferredItem($user);

        $this->mockSubscriptionService(false);

        $emailService = Mockery::mock(EmailService::class);
        $emailService->shouldNotReceive('setTo');
        $emailService->shouldNotReceive('fire');

        app()->instance(EmailService::class, $emailService);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_CANCELLED,
            'sent_at' => null,
        ]);
    }

    public function test_due_items_are_marked_as_failed_when_email_sending_fails(): void
    {
        $user = $this->createUser();

        $item = $this->createDeferredItem($user);

        $this->mockSubscriptionService();

        $this->mockEmailService($user, true);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_FAILED,
            'sent_at' => null,
        ]);
    }

    public function test_due_limited_sms_is_sent_successfully(): void
    {
        $message = 'Your proposal has been approved.';

        $user = $this->createUser(
            ['sms_enabled' => true],
            ['mobile' => '9123456789']
        );

        $item = $this->createDeferredItem($user, [
            'channel' => DeferredNotification::CHANNEL_SMS,
            'data' => [
                'message' => $message,
                'quota_limited' => true,
            ],
        ]);

        $subscriptionService = $this->mockSubscriptionService(
            true,
            'sms'
        );

        $subscriptionService->shouldReceive('increamentUsage')
            ->with('sms')
            ->once();

        $this->mockSmsServices($user, $message);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_SENT,
        ]);

        $this->assertNotNull($item->fresh()->sent_at);
    }

    public function test_due_unlimited_sms_is_sent_without_subscription_quota(): void
    {
        $message = 'Your project final file is ready.';

        $user = $this->createUser(
            ['sms_enabled' => true],
            ['mobile' => '9123456789']
        );

        $item = $this->createDeferredItem($user, [
            'channel' => DeferredNotification::CHANNEL_SMS,
            'data' => [
                'message' => $message,
                'quota_limited' => false,
            ],
        ]);

        $this->mockSmsServices($user, $message);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_SENT,
        ]);

        $this->assertNotNull($item->fresh()->sent_at);
    }

    public function test_due_sms_is_cancelled_when_sms_is_disabled(): void
    {
        $user = $this->createUser([
            'sms_enabled' => false,
        ]);

        $item = $this->createDeferredItem($user, [
            'channel' => DeferredNotification::CHANNEL_SMS,
            'data' => [
                'message' => 'Test SMS',
                'quota_limited' => true,
            ],
        ]);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_CANCELLED,
            'sent_at' => null,
        ]);
    }

    public function test_due_sms_is_cancelled_when_category_is_disabled(): void
    {
        $user = $this->createUser([
            'sms_enabled' => true,
        ]);

        $user->notificationCategorySettings()->create([
            'role' => 'freelancer',
            'category' => 'messages',
            'enabled' => false,
        ]);

        $item = $this->createDeferredItem($user, [
            'channel' => DeferredNotification::CHANNEL_SMS,
            'data' => [
                'message' => 'Test SMS',
                'quota_limited' => true,
            ],
        ]);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_CANCELLED,
            'sent_at' => null,
        ]);
    }

    public function test_due_sms_is_rescheduled_during_quiet_hours(): void
    {
        $user = $this->createUser([
            'sms_enabled' => true,
            'quiet_hours_enabled' => true,
            'quiet_hours_start' => '10:00:00',
            'quiet_hours_end' => '14:00:00',
            'timezone' => 'UTC',
        ]);

        $item = $this->createDeferredItem($user, [
            'channel' => DeferredNotification::CHANNEL_SMS,
            'data' => [
                'message' => 'Test SMS',
                'quota_limited' => false,
            ],
        ]);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $expectedScheduledAt = Carbon::parse(
            '2026-12-05 14:00:00',
            'UTC'
        )->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_PENDING,
            'scheduled_at' => $expectedScheduledAt,
            'sent_at' => null,
        ]);
    }

    public function test_due_limited_sms_is_cancelled_when_quota_is_unavailable(): void
    {
        $user = $this->createUser(
            ['sms_enabled' => true],
            ['mobile' => '9123456789']
        );

        $item = $this->createDeferredItem($user, [
            'channel' => DeferredNotification::CHANNEL_SMS,
            'data' => [
                'message' => 'Test SMS',
                'quota_limited' => true,
            ],
        ]);

        $this->mockSubscriptionService(false, 'sms');

        $smsService = Mockery::mock(SmsService::class);
        $smsService->shouldNotReceive('setText');

        $messageService = Mockery::mock(MessageService::class);
        $messageService->shouldNotReceive('send');

        app()->instance(SmsService::class, $smsService);
        app()->instance(MessageService::class, $messageService);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_CANCELLED,
            'sent_at' => null,
        ]);
    }

    public function test_due_sms_is_marked_as_failed_when_sending_fails(): void
    {
        $message = 'Test SMS';

        $user = $this->createUser(
            ['sms_enabled' => true],
            ['mobile' => '9123456789']
        );

        $item = $this->createDeferredItem($user, [
            'channel' => DeferredNotification::CHANNEL_SMS,
            'data' => [
                'message' => $message,
                'quota_limited' => false,
            ],
        ]);

        $this->mockSmsServices($user, $message, true);

        $processed = app(DeferredNotificationProcessor::class)
            ->processDueItems();

        $this->assertSame(1, $processed);

        $this->assertDatabaseHas('deferred_notifications', [
            'id' => $item->id,
            'status' => DeferredNotification::STATUS_FAILED,
            'sent_at' => null,
        ]);
    }
}

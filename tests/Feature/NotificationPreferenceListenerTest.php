<?php

namespace Tests\Feature;

use Tests\TestCase;
use Mockery;
use App\Models\User\User;
use App\Models\User\UserNotificationSetting;
use App\Broadcasting\SendWithoutLimit\SmsChannel;
use App\Broadcasting\SendWithLimit\EmailChannel;
use App\Broadcasting\SendWithLimit\NotificationChannel;
use App\Notifications\Contracts\HasNotificationCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use App\Models\User\UserNotificationCategorySetting;
class NotificationPreferenceListenerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    private function createFreelancer(array $settings): User
    {
        $user = User::factory()->freelancer()->create();

        $user->active_role = 'freelancer';
        $user->save();

        UserNotificationSetting::create(array_merge([
            'user_id' => $user->id,
            'in_app_enabled' => true,
            'email_enabled' => true,
            'sms_enabled' => false,
            'push_enabled' => false,
        ], $settings));

        return $user;
    }

    private function assertChannelBlocked(User $user, string $channel): void
    {
        $mock = Mockery::mock($channel);
        $mock->shouldNotReceive('send');

        $this->app->instance($channel, $mock);

        $user->notify(new TestPreferenceNotification($channel));
    }

    private function assertChannelAllowed(User $user, string $channel): void
    {
        $mock = Mockery::mock($channel);

        $mock->shouldReceive('send')
            ->once()
            ->with($user, Mockery::type(TestPreferenceNotification::class));

        $this->app->instance($channel, $mock);

        $user->notify(new TestPreferenceNotification($channel));
    }


    public function test_sms_channel_respects_user_preference(): void
    {
        $user = $this->createFreelancer(['sms_enabled' => false]);

        $this->assertDatabaseHas('user_notification_settings', [
            'user_id' => $user->id,
            'sms_enabled' => false,
        ]);

        $this->assertChannelBlocked($user, SmsChannel::class);

        $user->notificationSettings->update(['sms_enabled' => true]);

        $this->assertDatabaseHas('user_notification_settings', [
            'user_id' => $user->id,
            'sms_enabled' => true,
        ]);

        $this->assertChannelAllowed($user, SmsChannel::class);
    }

    public function test_email_channel_respects_user_preference(): void
    {
        $user = $this->createFreelancer(['email_enabled' => false]);

        $this->assertDatabaseHas('user_notification_settings', [
            'user_id' => $user->id,
            'email_enabled' => false,
        ]);

        $this->assertChannelBlocked($user, EmailChannel::class);

        $user->notificationSettings->update(['email_enabled' => true]);

        $this->assertDatabaseHas('user_notification_settings', [
            'user_id' => $user->id,
            'email_enabled' => true,
        ]);

        $this->assertChannelAllowed($user, EmailChannel::class);
    }

    public function test_in_app_channel_respects_user_preference(): void
    {
        $user = $this->createFreelancer(['in_app_enabled' => false]);

        $this->assertDatabaseHas('user_notification_settings', [
            'user_id' => $user->id,
            'in_app_enabled' => false,
        ]);

        $this->assertChannelBlocked($user, NotificationChannel::class);

        $user->notificationSettings->update(['in_app_enabled' => true]);

        $this->assertDatabaseHas('user_notification_settings', [
            'user_id' => $user->id,
            'in_app_enabled' => true,
        ]);

        $this->assertChannelAllowed($user, NotificationChannel::class);
    }


    public function test_disabled_category_blocks_all_notification_channels(): void
    {
        $user = $this->createFreelancer([
            'sms_enabled' => true,
            'email_enabled' => true,
            'in_app_enabled' => true,
        ]);

        UserNotificationCategorySetting::updateOrCreate(
            [
                'user_id' => $user->id,
                'role' => 'freelancer',
                'category' => 'proposal_status',
            ],
            [
                'enabled' => false,
            ]
        );

        $this->assertDatabaseHas('user_notification_category_settings', [
            'user_id' => $user->id,
            'role' => 'freelancer',
            'category' => 'proposal_status',
            'enabled' => false,
        ]);

        $this->assertChannelBlocked($user, SmsChannel::class);
        $this->assertChannelBlocked($user, EmailChannel::class);
        $this->assertChannelBlocked($user, NotificationChannel::class);
    }

    public function test_enabled_category_allows_all_notification_channels(): void
    {
        $user = $this->createFreelancer([
            'sms_enabled' => true,
            'email_enabled' => true,
            'in_app_enabled' => true,
        ]);

        UserNotificationCategorySetting::updateOrCreate(
            [
                'user_id' => $user->id,
                'role' => 'freelancer',
                'category' => 'proposal_status',
            ],
            [
                'enabled' => true,
            ]
        );

        $this->assertDatabaseHas('user_notification_category_settings', [
            'user_id' => $user->id,
            'role' => 'freelancer',
            'category' => 'proposal_status',
            'enabled' => true,
        ]);

        $this->assertChannelAllowed($user, SmsChannel::class);
        $this->assertChannelAllowed($user, EmailChannel::class);
        $this->assertChannelAllowed($user, NotificationChannel::class);
    }


}

class TestPreferenceNotification extends Notification implements HasNotificationCategory
{
    public function __construct(
        protected string $channel
    ) {
    }

    public function via($notifiable): array
    {
        return [$this->channel];
    }

    public function category(): string
    {
        return 'proposal_status';
    }
}

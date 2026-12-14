<?php

namespace App\Subscribers;

use App\Events\User\EmailChanged;
use App\Events\User\MobileConfirmed;
use App\Events\User\PasswordChanged;
use App\Events\User\PasswordReset;
use App\Events\User\RecoveryCodesRegenerated;
use App\Events\User\SocialAccountConnected;
use App\Events\User\SocialAccountDisconnected;
use App\Events\User\TwoFactorDisabled;
use App\Events\User\TwoFactorEnabled;
use App\Events\User\UserLoggedIn;
use App\Events\User\UserLoggedOut;
use App\Events\User\UsernameChanged;
use App\Events\User\UserRegistered;
use App\Http\Services\User\ActivityLogger;
use Illuminate\Events\Dispatcher;

class ActivityLogSubscriber
{
    public function __construct(
        private ActivityLogger $activityLogger,
    ) {
    }

    public function handlePasswordChanged(PasswordChanged $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.password_changed',
            category: 'security',
            severity: 'warning',
        );
    }

    public function handleEmailChanged(EmailChanged $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.email_changed',
            category: 'security',
            severity: 'warning',
            metadata: [
                'old_email' => $event->oldEmail,
                'new_email' => $event->newEmail,
            ],
        );
    }

    public function handleMobileConfirmed(MobileConfirmed $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.mobile_confirmed',
            category: 'security',
            severity: 'info',
            metadata: [
                'old_mobile' => $event->oldMobile,
                'new_mobile' => $event->newMobile,
            ],
        );
    }

    public function handleUsernameChanged(UsernameChanged $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'profile.username_changed',
            category: 'profile',
            severity: 'info',
            metadata: [
                'old_username' => $event->oldUsername,
                'new_username' => $event->newUsername,
            ],
        );
    }

    public function handleUserRegistered(UserRegistered $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.registered',
            category: 'security',
            severity: 'info',
            contextRole: $event->role,
            metadata: [
                'role' => $event->role,
            ],
        );
    }

    public function handleUserLoggedIn(UserLoggedIn $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.login',
            category: 'security',
            severity: 'info',
            metadata: [
                'client_type' => $event->clientType,
                'trusted_device' => $event->trustedDevice,
                'auth_provider' => $event->authProvider,
                'provider_email' => $event->providerEmail,
            ],
            ipAddress: $event->ipAddress,
            userAgent: $event->userAgent,
        );
    }

    public function handleUserLoggedOut(UserLoggedOut $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.logout',
            category: 'security',
            severity: 'info',
            ipAddress: $event->ipAddress,
            userAgent: $event->userAgent,
        );
    }

    public function handleTwoFactorEnabled(TwoFactorEnabled $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.two_factor_enabled',
            category: 'security',
            severity: 'info',
        );
    }

    public function handleTwoFactorDisabled(TwoFactorDisabled $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.two_factor_disabled',
            category: 'security',
            severity: 'warning',
        );
    }

    public function handleRecoveryCodesRegenerated(RecoveryCodesRegenerated $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.recovery_codes_regenerated',
            category: 'security',
            severity: 'warning',
            metadata: [
                'verification_method' => $event->verificationMethod,
                'codes_count' => $event->codesCount,
            ],
        );
    }

    public function handleSocialAccountConnected(
        SocialAccountConnected $event
    ): void {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.social_account_connected',
            category: 'security',
            severity: 'info',
            metadata: [
                'provider' => $event->provider,
                'provider_email' => $event->providerEmail,
            ],
        );
    }

    public function handleSocialAccountDisconnected(
        SocialAccountDisconnected $event
    ): void {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.social_account_disconnected',
            category: 'security',
            severity: 'warning',
            metadata: [
                'provider' => $event->provider,
                'provider_email' => $event->providerEmail,
            ],
        );
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->activityLogger->log(
            user: $event->user,
            eventKey: 'auth.password_reset',
            category: 'security',
            severity: 'warning',
        );
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(
            UserRegistered::class,
            [self::class, 'handleUserRegistered']
        );

        $events->listen(
            UserLoggedIn::class,
            [self::class, 'handleUserLoggedIn']
        );

        $events->listen(
            UserLoggedOut::class,
            [self::class, 'handleUserLoggedOut']
        );

        $events->listen(
            TwoFactorEnabled::class,
            [self::class, 'handleTwoFactorEnabled']
        );

        $events->listen(
            TwoFactorDisabled::class,
            [self::class, 'handleTwoFactorDisabled']
        );

        $events->listen(
            RecoveryCodesRegenerated::class,
            [self::class, 'handleRecoveryCodesRegenerated']
        );

        $events->listen(
            SocialAccountConnected::class,
            [self::class, 'handleSocialAccountConnected']
        );

        $events->listen(
            SocialAccountDisconnected::class,
            [self::class, 'handleSocialAccountDisconnected']
        );

        $events->listen(
            PasswordReset::class,
            [self::class, 'handlePasswordReset']
        );

        $events->listen(
            PasswordChanged::class,
            [self::class, 'handlePasswordChanged']
        );

        $events->listen(
            EmailChanged::class,
            [self::class, 'handleEmailChanged']
        );

        $events->listen(
            MobileConfirmed::class,
            [self::class, 'handleMobileConfirmed']
        );

        $events->listen(
            UsernameChanged::class,
            [self::class, 'handleUsernameChanged']
        );
    }
}

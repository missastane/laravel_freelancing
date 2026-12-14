<?php

namespace App\Events\User;

use App\Models\User\User;

class UserLoggedIn
{
    public function __construct(
        public User $user,
        public string $clientType,
        public ?string $ipAddress,
        public ?string $userAgent,
        public bool $trustedDevice,
        public ?string $authProvider = null,
        public ?string $providerEmail = null,
    ) {
    }
}
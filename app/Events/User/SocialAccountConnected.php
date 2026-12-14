<?php

namespace App\Events\User;

use App\Models\User\User;

class SocialAccountConnected
{
    public function __construct(
        public User $user,
        public string $provider,
        public ?string $providerEmail,
    ) {}
}
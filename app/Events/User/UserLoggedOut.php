<?php

namespace App\Events\User;

use App\Models\User\User;

class UserLoggedOut
{
    public function __construct(
        public User $user,
        public ?string $ipAddress,
        public ?string $userAgent,
    ) {}
}
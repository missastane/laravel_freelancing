<?php

namespace App\Events\User;

use App\Models\User\User;

class UserRegistered
{
    public function __construct(
        public User $user,
        public string $role,
    ) {}
}
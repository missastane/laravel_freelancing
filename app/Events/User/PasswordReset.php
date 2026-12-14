<?php

namespace App\Events\User;

use App\Models\User\User;

class PasswordReset
{
    public function __construct(
        public User $user,
    ) {}
}
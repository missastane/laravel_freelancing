<?php

namespace App\Events\User;

use App\Models\User\User;

class PasswordChanged
{
    public function __construct(
        public User $user,
    ) {}
}

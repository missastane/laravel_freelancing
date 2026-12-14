<?php

namespace App\Events\User;

use App\Models\User\User;

class TwoFactorEnabled
{
    public function __construct(
        public User $user,
    ) {}
}
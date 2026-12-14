<?php

namespace App\Events\User;

use App\Models\User\User;

class TwoFactorDisabled
{
    public function __construct(
        public User $user,
    ) {}
}
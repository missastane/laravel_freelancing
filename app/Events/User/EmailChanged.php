<?php

namespace App\Events\User;

use App\Models\User\User;

class EmailChanged
{
    public function __construct(
        public User $user,
        public string $oldEmail,
        public string $newEmail,
    ) {}
}
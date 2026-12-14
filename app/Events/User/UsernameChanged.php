<?php

namespace App\Events\User;

use App\Models\User\User;

class UsernameChanged
{
    public function __construct(
        public User $user,
        public string $oldUsername,
        public string $newUsername,
    ) {}
}

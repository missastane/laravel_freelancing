<?php

namespace App\Events\User;

use App\Models\User\User;

class MobileConfirmed
{
    public function __construct(
        public User $user,
        public ?string $oldMobile,
        public string $newMobile,
    ) {}
}

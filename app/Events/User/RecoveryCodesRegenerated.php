<?php

namespace App\Events\User;

use App\Models\User\User;

class RecoveryCodesRegenerated
{
    public function __construct(
        public User $user,
        public string $verificationMethod,
        public int $codesCount,
    ) {}
}

<?php

namespace App\Notifications\Contracts;

interface DigestableNotification
{
    public function toDigest($notifiable): array;
}
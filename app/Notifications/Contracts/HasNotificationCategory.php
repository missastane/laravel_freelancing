<?php

namespace App\Notifications\Contracts;

interface HasNotificationCategory
{
    public function category(): string;
}
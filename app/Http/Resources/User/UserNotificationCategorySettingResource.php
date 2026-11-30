<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserNotificationCategorySettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'role' => $this['role'],
            'categories' => $this['categories'],
        ];
    }
}

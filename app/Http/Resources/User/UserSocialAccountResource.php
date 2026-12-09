<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSocialAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'provider' => $this->provider,
            'provider_email' => $this->provider_email,
            'provider_name' => $this->provider_name,
            'avatar' => $this->avatar,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
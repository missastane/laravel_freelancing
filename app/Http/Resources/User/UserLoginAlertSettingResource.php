<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserLoginAlertSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'login_alerts_email' => $this->login_alerts_email,
            'login_alerts_in_app' => $this->login_alerts_in_app,
        ];
    }
}
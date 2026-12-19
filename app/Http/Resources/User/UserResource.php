<?php

namespace App\Http\Resources\User;

use App\Http\Resources\Locale\CityOptionResource;
use App\Http\Resources\Locale\CountryOptionResource;
use App\Http\Resources\Locale\ProvinceOptionResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'mobile' => $this->mobile,
            'mobile_verified_at' => $this->mobile_verified_at,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'national_code' => $this->national_code,
            'gender' => $this->gender,
            'gender_type' => $this->gender_value,
            'birth_date' => $this->birth_date,
            'avatar_photo' => $this->profile_photo_path,
            'activation' => $this->activation,
            'activation_type' => $this->activation_value,
            'activation_date' => $this->activation_date,
            'active_role' => $this->active_role,
            'about_me' => $this->about_me,
            'location' => [
                'country' => new CountryOptionResource($this->location?->country),
                'province' => new ProvinceOptionResource($this->location?->province),
                'city' => new CityOptionResource($this->location?->city)
            ],
            'two_factor_enabled' => (bool) $this->twoFactorAuth?->isEnabled(),
            'account_deletion_request' => $this->whenLoaded(
                'accountDeletionRequests',
                function () {
                    $deletionRequest = $this->accountDeletionRequests->first();

                    if (!$deletionRequest) {
                        return null;
                    }

                    return [
                        'id' => $deletionRequest->id,
                        'status' => $deletionRequest->status,
                        'scheduled_for' => $deletionRequest->scheduled_for,
                        'created_at' => $deletionRequest->created_at,
                    ];
                }
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
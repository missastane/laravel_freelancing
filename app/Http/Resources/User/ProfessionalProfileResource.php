<?php

namespace App\Http\Resources\User;

use App\Http\Resources\Locale\CityOptionResource;
use App\Http\Resources\Locale\CountryOptionResource;
use App\Http\Resources\Locale\ProvinceOptionResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfessionalProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'avatar_photo' => $this->profile_photo_path,
            'active_role' => $this->active_role,
            'about_me' => $this->about_me,

            'location' => [
                'country' => new CountryOptionResource($this->location?->country),
                'province' => new ProvinceOptionResource($this->location?->province),
                'city' => new CityOptionResource($this->location?->city),
            ],

            'created_at' => $this->created_at,
        ];
    }
}

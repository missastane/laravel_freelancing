<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserEducationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'province' => [
                'id' => $this->province_id,
                'name' => $this->province?->name,
            ],
            'country' => [
                'id' => $this->province?->country_id,
                'name' => $this->province?->country?->name
            ],
            'university_name' => $this->university_name,
            'field_of_study' => $this->field_of_study,
            'degree' => $this->degree,
            'start_year' => $this->start_year,
            'end_year' => $this->end_year,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}

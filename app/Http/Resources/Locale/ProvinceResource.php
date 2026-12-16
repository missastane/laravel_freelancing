<?php

namespace App\Http\Resources\Locale;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProvinceResource extends JsonResource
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
            'name' => $this->name,
            'country' => [
                'id' => $this->country_id,
                'name' => $this->country?->name,
                'code' => $this->country?->code,
            ],
            'cities' => [
                $this->cities
                ? $this->cities->map(function ($city) {
                    return [
                        'id' => $city->id,
                        'name' => $city->name,
                    ];
                })
                : null,
            ],
        ];
    }
}

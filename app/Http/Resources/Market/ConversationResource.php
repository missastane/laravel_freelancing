<?php

namespace App\Http\Resources\Market;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'employer' => auth()->user()->user_type == 2
                ? [
                    'id' => $this->employer->id,
                    'first_name' => $this->employer->first_name,
                    'last_name' => $this->employer->last_name,
                ]
                : [
                    'username' => $this->employer->username,
                ],

            'freelancer' => auth()->user()->user_type == 2
                ? [
                    'id' => $this->freelancer->id,
                    'first_name' => $this->freelancer->first_name,
                    'last_name' => $this->freelancer->last_name,
                ]
                : [
                    'username' => $this->freelancer->username,
                ],

            'status' => $this->status_value,

            'messages' => MessageResource::collection(
                $this->whenLoaded('messages')
            ),
        ];
    }
}
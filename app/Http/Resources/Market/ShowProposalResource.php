<?php

namespace App\Http\Resources\Market;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowProposalResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'project' => new ShortProjectResource(
                $this['proposal']->project
            ),
            'proposal' =>
                new ProposalResource($this['proposal'])
            ,
            'conversation' => $this['conversation']
                ? new ConversationResource($this['conversation'])
                : null,
        ];
    }
}

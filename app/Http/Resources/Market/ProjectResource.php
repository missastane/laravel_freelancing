<?php

namespace App\Http\Resources\Market;

use Illuminate\Http\Request;

class ProjectResource extends ShortProjectResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'is_favorite' => auth()->check() && auth()->user()->active_role === 'freelancer'
                ? (bool) ($this->is_favorite ?? false)
                : null,

            'proposals_count' => auth()->check() && auth()->user()->active_role === 'employer'
                ? $this->proposals_count
                : null,
        ]);
    }
}
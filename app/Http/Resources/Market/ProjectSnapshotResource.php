<?php

namespace App\Http\Resources\Market;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectSnapshotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employer' => [
                'id' => $this->employer->id,
                'username' => $this->employer->username,
            ],
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'project_category_id' => $this->project_category_id,
            'duration_time' => $this->duration_time,
            'amount' => $this->amount,
            'status' => $this->status,
            'is_full_time' => $this->is_full_time,

            'skills' => $this->skills->map(fn($skill) => [
                'id' => $skill->id,
                'name' => $skill->original_title,
                'persian_title' => $skill->persian_title,
            ])->values(),

            'files' => $this->files->map(fn($file) => [
                'id' => $file->id,
                'name' => $file->file_name,
                'path' => $file->file_path,
                'mime_type' => $file->mime_type,
                'size' => $file->file_size,
            ])->values(),
        ];
    }
}
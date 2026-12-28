<?php

namespace App\Http\Services\Market;

use App\Http\Resources\Market\ProjectSnapshotResource;
use App\Models\Market\Project;
use App\Models\Market\ProjectRevision;

class ProjectRevisionService
{
    public function createInitialRevision(Project $project): ProjectRevision
    {
        $project->load(['skills', 'files']);

        $revision = ProjectRevision::create([
            'project_id' => $project->id,
            'version' => 1,
            'data' => $this->getProjectSnapshot($project),
            'is_scope_changed' => false,
        ]);

        $project->current_revision_id = $revision->id;
        $project->save();

        return $revision;
    }

    public function createRevision(
        Project $project,
        bool $isScopeChanged = false
    ): ProjectRevision {
        $project->load(['employer', 'skills', 'files']);

        $version = $project->revisions()->max('version') + 1;

        $revision = ProjectRevision::create([
            'project_id' => $project->id,
            'version' => $version,
            'data' => (new ProjectSnapshotResource($project))->resolve(),
            'is_scope_changed' => $isScopeChanged,
        ]);

        $project->current_revision_id = $revision->id;
        $project->save();

        return $revision;
    }

    private function getProjectSnapshot(Project $project): array
    {
        $project->load(['skills', 'files', 'employer']);

        return (new ProjectSnapshotResource($project))->resolve();
    }
}
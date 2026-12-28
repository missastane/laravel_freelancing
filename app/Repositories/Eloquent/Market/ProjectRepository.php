<?php

namespace App\Repositories\Eloquent\Market;

use App\Models\Market\Project;
use App\Models\User\User;
use App\Repositories\Contracts\Market\ProjectRepositoryInterface;
use App\Repositories\Eloquent\BaseRepository;
use App\Traits\HasCreateTrait;
use App\Traits\HasDeleteTrait;
use App\Traits\HasListTrait;
use App\Traits\HasShowTrait;
use App\Traits\HasUpdateTrait;

class ProjectRepository extends BaseRepository implements ProjectRepositoryInterface
{
    use HasShowTrait;
    use HasListTrait;
    use HasCreateTrait;
    use HasUpdateTrait;
    use HasDeleteTrait;
    public function __construct(Project $model)
    {
        parent::__construct($model);
    }

    public function getProjectsQuery(array $data, ?User $user = null)
    {
        $query = $this->model
            ->where('status', "!=", Project::STATUS_CANCELLED)
            ->filter($data)
            ->with('employer', 'category', 'files', 'skills')
            ->withCount('proposals');

        if (auth()->check() && auth()->user()->active_role === 'freelancer') {
            $query->withExists([
                'favorites as is_favorite' => fn($query) =>
                    $query->where('user_id', auth()->id()),
            ]);
        }


        if ($user) {
            $query->where('user_id', $user->id);
        }

        return $query
            ->orderBy(
                $data['sort_by'] ?? 'created_at',
                $data['sort_dir'] ?? 'desc'
            )
            ->paginate($data['per_page'] ?? 15);
    }

    public function showProject(Project $project)
    {
        $project->loadCount('proposals');

        if (auth()->check() && auth()->user()->active_role === 'freelancer') {
            $project->loadExists([
                'favorites as is_favorite' => fn($query) =>
                    $query->where('user_id', auth()->id()),
            ]);
        }

        $project = $this->showWithRelations($project, ['files', 'skills']);

        return $project;
    }

    public function syncSkills(Project $project, array $skills)
    {
        return $project->skills()->sync($skills);
    }

}
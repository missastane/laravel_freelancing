<?php

namespace App\Repositories\Eloquent\User;

use App\Models\Market\WorkExperience;
use App\Repositories\Contracts\User\WorkExperienceRepositoryInterface;
use App\Repositories\Eloquent\BaseRepository;
use App\Traits\HasCreateTrait;
use App\Traits\HasDeleteTrait;
use App\Traits\HasShowTrait;
use App\Traits\HasUpdateTrait;

class WorkExperienceRepository extends BaseRepository implements WorkExperienceRepositoryInterface
{
    use HasCreateTrait;
    use HasDeleteTrait;
    use HasShowTrait;
    use HasUpdateTrait;
    public function __construct(WorkExperience $model)
    {
        parent::__construct($model);
    }
    public function getUserExperiences(array $data)
    {
        $workExperiences = $this->model->where('user_id', auth()->id())
            ->with('province', 'province.country')
            ->orderBy($data['sort_by'] ?? 'created_at', $data['sort_dir'] ?? 'desc')
            ->paginate($data['per_page'] ?? 15);
        return $workExperiences;
    }

    public function showExperience(WorkExperience $workExperience)
    {
        $result = $this->showWithRelations($workExperience, ['province']);
        return $result;
    }

}
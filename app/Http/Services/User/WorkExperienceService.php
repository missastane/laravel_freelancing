<?php

namespace App\Http\Services\User;

use App\Models\Market\WorkExperience;
use App\Repositories\Contracts\User\WorkExperienceRepositoryInterface;

class WorkExperienceService
{
    public function __construct(protected WorkExperienceRepositoryInterface $workExperienceRepository)
    {
    }

    public function getUserExperiences(array $data)
    {
        return $this->workExperienceRepository->getUserExperiences($data);
    }

    public function storeExperience(array $data)
    {
        $data['user_id'] = auth()->id();
        return $this->workExperienceRepository->create($data);
    }

    public function showExperience(WorkExperience $workExperience)
    {
        return $this->workExperienceRepository->showExperience($workExperience);
    }

    public function updateExperience(WorkExperience $workExperience, array $data)
    {
        $this->workExperienceRepository->update($workExperience, $data);
        return $workExperience->fresh('province','province.country');
    }

    public function deleteExperience(WorkExperience $workExperience)
    {
        return $this->workExperienceRepository->delete($workExperience);
    }
}
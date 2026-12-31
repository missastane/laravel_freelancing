<?php

namespace App\Http\Services\User;

class UserSkillService
{
    public function getUserSkills()
    {
        return auth()->user()->skills()->get();
    }

    public function syncUserSkills(array $skillIds)
    {
        $user = auth()->user();

        $user->skills()->sync($skillIds);

        return $user->skills()->get();
    }
}
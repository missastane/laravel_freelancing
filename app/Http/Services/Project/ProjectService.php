<?php

namespace App\Http\Services\Project;

use App\Exceptions\ProjectViewLimitException;
use App\Http\Services\Favorite\FavoriteService;
use App\Http\Services\FileManagemant\FileManagementService;
use App\Http\Services\Market\ProjectRevisionService;
use App\Http\Services\Public\MediaStorageService;
use App\Http\Services\User\AccountDeletionGuardService;
use App\Jobs\SendNotificationForNewProject;
use App\Jobs\SendNotificationForUpdatingProject;
use App\Models\Market\File;
use App\Models\Market\Project;
use App\Models\Market\Proposal;
use App\Models\User\User;
use App\Notifications\ProjectRemovedNotification;
use App\Notifications\RemoveProjectNotification;
use App\Repositories\Contracts\Market\ProjectCategoryRepositoryInterface;
use App\Repositories\Contracts\Market\ProjectRepositoryInterface;
use App\Repositories\Contracts\Market\ProposalRepositoryInterface;
use App\Repositories\Contracts\Market\SkillRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Http\Services\Notification\SubscriptionUsageManagerService;
use Illuminate\Support\Facades\Notification;
class ProjectService
{
    public function __construct(
        private ProjectRepositoryInterface $projectRepository,
        protected ProjectCategoryRepositoryInterface $projectCategoryRepository,
        protected MediaStorageService $mediaStorageService,
        protected SkillRepositoryInterface $skillRepository,
        protected UserRepositoryInterface $userRepository,
        protected ProposalRepositoryInterface $proposalRepository,
        protected FavoriteService $favoriteService,
        protected FileManagementService $fileManagementService,
        protected AccountDeletionGuardService $accountDeletionGuardService,
        protected ProjectRevisionService $projectRevisionService
    ) {
    }

    public function getProjects(array $data)
    {
        return $this->projectRepository->getProjectsQuery($data);
    }

    private function userProjectsCacheTag(int $userId): string
    {
        return "user:{$userId}:projects";
    }

    public function clearUserProjectsCache(User $user): void
    {
        Cache::tags([
            $this->userProjectsCacheTag($user->id),
        ])->flush();
    }

    public function getUserPrjects(?User $user = null, array $data)
    {
        $userId = $user?->id ?? auth()->id();

        $cacheKey = md5(json_encode($data));
        return Cache::tags([
            $this->userProjectsCacheTag($userId),
        ])->rememberForever(
                $cacheKey,
                fn() => $this->projectRepository->getProjectsQuery($data, $user)
            );
    }

    public function options(): array
    {
        return [
            'categories' => $this->projectCategoryRepository->getOptions(),
            'skills' => $this->skillRepository->skillOption()
        ];
    }

    public function storeProject(array $data): Project
    {
        $user = auth()->user();

        $project = DB::transaction(function () use ($data, $user) {

            $lockedUser = $this->accountDeletionGuardService
                ->lockUserForCommercialAction($user->id);

            $data['user_id'] = $lockedUser->id;

            $project = $this->projectRepository->create($data);

            if (!empty($data['files'])) {
                $this->mediaStorageService->storeMultipleFiles(
                    $data['files'],
                    Project::class,
                    $project->id,
                    "files/projects/{$project->id}",
                    'public'
                );
            }

            $this->projectRepository->syncSkills($project, $data['skills']);

            $this->projectRevisionService->createInitialRevision($project);

            return $project;
        });

        if ($project) {
            $this->clearUserProjectsCache($user);
        }

        $freelancers = $this->userRepository->getFreelancerWithSkills($data['skills']);

        SendNotificationForNewProject::dispatch($freelancers);

        return $project;
    }

    public function viewProjectDetails(Project $project): array
    {
        $user = auth()->user();
        $usageService = app(SubscriptionUsageManagerService::class, ['user' => $user]);

        if (!$usageService->canUse('view_details')) {
            throw new ProjectViewLimitException();
        }
        $stats = $this->proposalRepository->getProjectProposalsStats($project);
        // مصرف کاربر یکی اضافه میشه
        $usageService->increamentUsage('view_details');
        return [
            'project' => $this->projectRepository->showProject($project),
            'stats' => $stats
        ];
    }

    public function showProject(Project $project)
    {
        return $this->projectRepository->showProject($project);
    }

    public function updateProject(Project $project, array $data)
    {
        $isScopeChanged = $data['is_scope_changed'] ?? false;

        [$updatedProject, $proposedFreelancers] = DB::transaction(
            function () use ($data, $project, $isScopeChanged) {

                // دریافت فریلنسرها قبل از تغییر وضعیت پیشنهادها
                $proposedFreelancers = $this->userRepository->getproposedFreelancers(
                    $project,
                    [Proposal::STATUS_PENDING]
                );

                // فیلدهای مربوط به Revision نباید وارد جدول projects شوند
                $projectData = Arr::except($data, [
                    'files',
                    'skills',
                    'is_scope_changed',
                ]);

                if (!empty($projectData)) {
                    $this->projectRepository->update($project, $projectData);
                }

                if (array_key_exists('skills', $data)) {
                    $this->projectRepository->syncSkills(
                        $project,
                        $data['skills']
                    );
                }

                if (!empty($data['files'])) {
                    $this->mediaStorageService->storeMultipleFiles(
                        $data['files'],
                        Project::class,
                        $project->id,
                        "files/projects/{$project->id}",
                        'public'
                    );
                }

                $updatedProject = $project->refresh();

                // ایجاد Revision جدید و تغییر current_revision_id
                $this->projectRevisionService->createRevision(
                    $updatedProject,
                    $isScopeChanged
                );

                // فقط پیشنهادهای در انتظار بررسی لغو می‌شوند
                if ($isScopeChanged) {
                    $updatedProject->proposals()
                        ->where('status', Proposal::STATUS_PENDING)
                        ->update([
                            'status' => Proposal::STATUS_CANCELLED,
                        ]);
                }

                return [
                    $updatedProject->refresh(),
                    $proposedFreelancers,
                ];
            }
        );

        $this->clearUserProjectsCache(auth()->user());

        SendNotificationForUpdatingProject::dispatch(
            $proposedFreelancers,
            $updatedProject,
            $isScopeChanged
        );

        return $updatedProject;
    }

    public function toggleFullTime(Project $project)
    {
        // $project->is_full_time = $project->is_full_time === 1 ? 2 : 1;
        // if ($project->save()) {
        //     $message = $project->is_full_time == 1 ?
        //         'پروژه به حالت تمام وقت درآمد' :
        //         'پروژه از حالت تمام وقت خارج شد';
        //     return $message;
        // }
        // return null;
    }

    public function addToFavorite(Project $project)
    {
        $inputs = [];
        $inputs['favoritable_type'] = Project::class;
        $inputs['favoritable_id'] = $project->id;
        $this->favoriteService->addToFavorite($inputs);
        return $this->projectRepository->showProject($project);
    }

    public function removeFavorite(Project $project)
    {
        $this->favoriteService->removeFavorite($project);
        return $this->projectRepository->showProject($project);
    }
    public function deleteProjectFile(File $file)
    {
        $user = auth()->user();

        $result = $this->fileManagementService->deleteFile($file);

        if ($result) {
            $this->clearUserProjectsCache($user);
        }

        return $result;
    }

    public function deleteProject(Project $project)
    {
        $user = auth()->user();
        $isAdmin = $user->active_role === 'admin';

        [$deleted, $proposedFreelancers] = DB::transaction(function () use ($project, $isAdmin) {
            // دریافت فریلنسرهایی که پیشنهادشان هنوز Pending است
            $proposedFreelancers = $this->userRepository->getproposedFreelancers(
                $project,
                [Proposal::STATUS_PENDING]
            );

            // لغو پیشنهادهای در انتظار بررسی
            $project->proposals()
                ->where('status', Proposal::STATUS_PENDING)
                ->update([
                    'status' => Proposal::STATUS_CANCELLED,
                ]);

            // حذف پروژه
            $deleted = $this->projectRepository->delete($project);

            return [$deleted, $proposedFreelancers];
        });

        if (!$deleted) {
            return false;
        }

        $this->clearUserProjectsCache($user);

        // اطلاع‌رسانی به فریلنسرها
        Notification::send(
            $proposedFreelancers,
            new ProjectRemovedNotification($project, $isAdmin)
        );

        // اگر حذف توسط ادمین بوده، به کارفرما هم اطلاع داده شود
        if ($isAdmin) {
            $project->employer->notify(
                new RemoveProjectNotification(
                    __('notifications.project_removed.employer_by_admin', [
                        'title' => $project->title,
                    ])
                )
            );
        }

        return true;
    }
}
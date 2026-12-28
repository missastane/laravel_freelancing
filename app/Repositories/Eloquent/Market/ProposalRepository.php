<?php

namespace App\Repositories\Eloquent\Market;

use App\Http\Resources\Market\EmployerProposalsResource;
use App\Http\Resources\Market\FreelancerProposalResource;
use App\Http\Resources\Market\ProposalResource;
use App\Http\Resources\ResourceCollections\BaseCollection;
use App\Models\Market\Project;
use App\Models\Market\Proposal;
use App\Models\User\User;
use App\Repositories\Contracts\Market\ProposalRepositoryInterface;
use App\Repositories\Eloquent\BaseRepository;
use App\Traits\HasCreateTrait;
use App\Traits\HasDeleteTrait;
use App\Traits\HasShowTrait;
use App\Traits\HasUpdateTrait;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\DB;

class ProposalRepository extends BaseRepository implements ProposalRepositoryInterface
{
    use HasCreateTrait;
    use HasShowTrait;
    use HasUpdateTrait;
    use HasDeleteTrait;
    public function __construct(Proposal $proposal)
    {
        parent::__construct($proposal);
    }

    public function existsForProjectAndFreelancer($projectId, $freelancerId): bool
    {
        return $this->model
            ->where('project_id', $projectId)
            ->where('freelancer_id', $freelancerId)
            ->exists();
    }

    public function showProposal(Proposal $proposal): Proposal
    {
        return $this->showWithRelations($proposal, [
            'project.employer',
            'project.category',
            'project.skills',
            'project.files',
            'milestones',
        ]);
    }

    private function getProposalStatusCounts($query): array
    {
        $counts = (clone $query)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pending = (int) ($counts[Proposal::STATUS_PENDING] ?? 0);
        $approved = (int) ($counts[Proposal::STATUS_APPROVED] ?? 0);
        $rejected = (int) ($counts[Proposal::STATUS_REJECTED] ?? 0);
        $withdrawn = (int) ($counts[Proposal::STATUS_WITHDRAWN] ?? 0);

        return [
            'all' => $pending + $approved + $rejected + $withdrawn,
            'pending' => $pending,
            'approved' => $approved,
            'rejected' => $rejected,
            'withdrawn' => $withdrawn,
        ];
    }

    public function getProposals(array $data)
    {
        $user = auth()->user();

        $query = $this->model
            ->where('freelancer_id', $user->id);

        $statusCounts = $this->getProposalStatusCounts($query);

        $proposals = (clone $query)
            ->filterByStatus($data['status'] ?? null)
            ->with('project', 'milestones')
            ->orderBy(
                $data['sort_by'] ?? 'created_at',
                $data['sort_dir'] ?? 'desc'
            )
            ->paginate($data['per_page'] ?? 15);

        return [
            'proposals' => $proposals,
            'status_counts' => $statusCounts,
        ];
    }

    public function getProjectProposals(Project $project, array $data)
    {
        $query = $project->proposals();

        $statusCounts = $this->getProposalStatusCounts($query);

        $proposals = (clone $query)
            ->filterByStatus($data['status'] ?? null)
            ->with('milestones', 'project')
            ->orderBy(
                $data['sort_by'] ?? 'created_at',
                $data['sort_dir'] ?? 'desc'
            )
            ->paginate($data['per_page'] ?? 15);

        return [
            'proposals' => $proposals,
            'status_counts' => $statusCounts,
        ];
    }
    public function updateWhere(array $conditions, array $data): int
    {
        return $this->model->where($conditions)->update($data);
    }

    public function getProjectProposalsStats(Project $project): array
    {
        $proposals = Proposal::with('milestones')
            ->where('project_id', $project->id)
            ->get();

        $totals = $proposals->map(function ($proposal) {
            return [
                'total_duration' => $proposal->milestones->sum('duration_time'),
                'total_amount' => $proposal->milestones->sum('amount'),
            ];
        });

        return [
            'min_days' => $totals->min('total_duration'),
            'max_days' => $totals->max('total_duration'),
            'min_price' => $totals->min('total_amount'),
            'max_price' => $totals->max('total_amount'),
        ];
    }



}
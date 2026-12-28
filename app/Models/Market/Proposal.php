<?php

namespace App\Models\Market;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;


class Proposal extends Model
{
    use HasFactory, SoftDeletes;
    protected static function newFactory()
    {
        return \Database\Factories\ProposalFactory::new();
    }

    protected $fillable = [
        'project_id',
        'freelancer_id',
        'description',
        'total_amount',
        'total_duration_time',
        'status',
        'due_date',
        'project_revision_id'
    ];

    protected $hidden = ['project_id', 'freelancer_id', 'status'];
    protected function casts()
    {
        return ['due_date' => 'datetime'];
    }

    public const STATUS_PENDING = 1;
    public const STATUS_APPROVED = 2;
    public const STATUS_REJECTED = 3;
    public const STATUS_WITHDRAWN = 4;
    public const STATUS_CANCELLED = 5;

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function projectRevision(): BelongsTo
    {
        return $this->belongsTo(ProjectRevision::class);
    }

    public function freelancer()
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    public function milestones()
    {
        return $this->hasMany(ProposalMilestone::class, 'proposal_id');
    }
    public function favorites()
    {
        return $this->morphMany('App\Models\User\Favorite', 'favoritable');
    }
    public function getStatusValueAttribute()
    {
        switch ($this->status) {
            case 1:
                $result = __('entity.status.pending');
                break;
            case 2:
                $result = __('entity.status.approved');
                break;
            case 3:
                $result = __('entity.status.rejected');
                break;
            case 4:
                $result = __('entity.status.withdrawn');
                break;
            case 5:
                $result = __('entity.status.canceled');
                break;
            default:
                $result = __('entity.status.pending');
                break;
        }
        return $result;
    }

    public function getStatusKeyAttribute(): string
    {
        return match ((int) $this->status) {
            self::STATUS_PENDING => 'pending',
            self::STATUS_APPROVED => 'approved',
            self::STATUS_REJECTED => 'rejected',
            self::STATUS_WITHDRAWN => 'withdrawn',
            self::STATUS_CANCELLED => 'cancelled',
            default => 'pending',
        };
    }

    public function scopeFilterByStatus($query, $status)
    {
        // convert 
        $proposalStatuses = [
            'pending' => self::STATUS_PENDING,
            'approved' => self::STATUS_APPROVED,
            'rejected' => self::STATUS_REJECTED,
            'withdrawn' => self::STATUS_WITHDRAWN,
            'cancelled' => self::STATUS_CANCELLED,
        ];

        // if the type is valid filters query
        if (isset($proposalStatuses[$status])) {
            return $query->where('status', $proposalStatuses[$status]);
        }
        // return all the proposals
        return $query;
    }
}

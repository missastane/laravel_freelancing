<?php

namespace App\Models\Market;

use App\Models\Content\Tag;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Cviebrock\EloquentSluggable\Sluggable;

class Project extends Model
{
    use HasFactory, SoftDeletes;
    use Sluggable;
    protected static function newFactory()
    {
        return \Database\Factories\ProjectFactory::new();
    }

    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'title'
            ]
        ];
    }
    protected $fillable = ['user_id', 'project_category_id', 'title', 'slug', 'description', 'duration_time', 'amount', 'status', 'current_revision_id'];
    protected $hidden = ['project_category_id', 'status', 'user_id', 'is_full_time'];

    public const STATUS_PENDING = 1;
    public const STATUS_IN_PROGRESS = 2;
    public const STATUS_COMPLETED = 3;
    public const STATUS_CANCELLED = 4;

    public function employer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    public function currentProjectRevision(): BelongsTo
    {
        return $this->belongsTo(ProjectRevision::class, 'current_revision_id');
    }

    public function revisions()
    {
        return $this->hasMany(ProjectRevision::class, 'project_id');
    }

    public function proposals()
    {
        return $this->hasMany(Proposal::class, 'project_id');
    }
    public function orders()
    {
        return $this->hasMany(Order::class, 'project_id');
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class);
    }
    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
    public function files()
    {
        return $this->morphMany('App\Models\Market\File', 'filable');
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
                $result = __('entity.status.in_progress');
                break;
            case 3:
                $result = __('entity.status.completed');
                break;
            case 4:
                $result = __('entity.status.canceled');
                break;
            default:
                $result = __('entity.status.pending');
        }
        return $result;
    }

    public function getStatusKeyAttribute(): string
    {
        return match ((int) $this->status) {
            self::STATUS_PENDING => 'pending',
            self::STATUS_IN_PROGRESS => 'in_progress',
            self::STATUS_COMPLETED => 'completed',
            self::STATUS_CANCELLED => 'cancelled',
            default => 'pending',
        };
    }
    private function convertToCodes($statuses, $mapping)
    {
        // get statuses('processing, sending,canceling) and return an array and convert to a cellection
        return collect(explode(',', $statuses))
            ->map(fn($s) => $mapping[trim($s)] ?? (is_numeric($s) ? (int) $s : null))
            ->filter()
            ->toArray();
        // after enters a loop and each member will be trim. if a member exist in mapping , returns a code
        // will be returns as int unless returns null. then null will be removed by filter method and convert toarray.
    }
    private function getStatusCodes($statuses)
    {
        return $this->convertTocodes(
            $statuses,
            [
                'pending' => self::STATUS_PENDING,
                'processing' => self::STATUS_IN_PROGRESS,
                'completed' => self::STATUS_COMPLETED,
                'canceled' => self::STATUS_CANCELLED
            ]
        );
    }

    public function scopeStatus($query, $status)
    {
        return $query->whereIn('status', $this->getStatusCodes($status));
    }

    public function scopeCategory($query, $categoryId)
    {
        return $query->where('project_category_id', $categoryId);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where('title', 'LIKE', "%{$search}%");
    }

    public function scopeFilter($query, array $filters)
    {
        return $query
            ->when(
                !empty($filters['status']),
                fn($q) => $q->status($filters['status'])
            )
            ->when(
                !empty($filters['category_id']),
                fn($q) => $q->category($filters['category_id'])
            )
            ->when(
                !empty($filters['search']),
                fn($q) => $q->search($filters['search'])
            );
    }
}

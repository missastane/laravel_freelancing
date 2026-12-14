<?php

namespace App\Models\User;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Builder;
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'event_key',
        'category',
        'severity',
        'context_role',
        'subject_type',
        'subject_id',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeCategory(
        Builder $query,
        ?string $category
    ): Builder {
        return $query->when(
            filled($category),
            fn(Builder $query) => $query->where('category', $category)
        );
    }

    public function scopeSeverity(
        Builder $query,
        ?string $severity
    ): Builder {
        return $query->when(
            filled($severity),
            fn(Builder $query) => $query->where('severity', $severity)
        );
    }

    public function scopeEventKey(
        Builder $query,
        ?string $eventKey
    ): Builder {
        return $query->when(
            filled($eventKey),
            fn(Builder $query) => $query->where('event_key', $eventKey)
        );
    }

    public function scopeApplyFilters(
        Builder $query,
        array $filters = []
    ): Builder {
        return $query
            ->category($filters['category'] ?? null)
            ->severity($filters['severity'] ?? null)
            ->eventKey($filters['event_key'] ?? null);
    }
}

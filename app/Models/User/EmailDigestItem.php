<?php

namespace App\Models\User;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailDigestItem extends Model
{
    public const STATUS_PENDING = 1;
    public const STATUS_SENT = 2;
    public const STATUS_CANCELLED = 3;
    public const STATUS_FAILED = 4;

    protected $fillable = [
        'user_id',
        'notification_type',
        'category',
        'subject',
        'message',
        'action_url',
        'metadata',
        'scheduled_at',
        'sent_at',
        'status'
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

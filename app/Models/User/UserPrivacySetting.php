<?php

namespace App\Models\User;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPrivacySetting extends Model
{
    protected $fillable = [
        'user_id',
        'show_online_status',
        'show_last_seen',
        'who_can_message',
        'allow_attachments',
        'show_reviews',
    ];

    protected function casts(): array
    {
        return [
            'show_online_status' => 'boolean',
            'show_last_seen' => 'boolean',
            'allow_attachments' => 'boolean',
            'show_reviews' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

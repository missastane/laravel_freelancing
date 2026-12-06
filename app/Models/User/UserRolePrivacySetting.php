<?php

namespace App\Models\User;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserRolePrivacySetting extends Model
{
    protected $fillable = [
        'user_id',
        'role',
        'profile_visibility',
        'allow_search_indexing',
        'show_hourly_rate',
        'show_availability',
        'show_company_profile',
    ];

    protected function casts(): array
    {
        return [
            'allow_search_indexing' => 'boolean',
            'show_hourly_rate' => 'boolean',
            'show_availability' => 'boolean',
            'show_company_profile' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

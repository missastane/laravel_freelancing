<?php

namespace App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLoginAlertSetting extends Model
{
    protected $fillable = [
        'user_id',
        'login_alerts_email',
        'login_alerts_in_app',
    ];

    protected function casts(): array
    {
        return [
            'login_alerts_email' => 'boolean',
            'login_alerts_in_app' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

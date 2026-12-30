<?php

namespace App\Models\Market;

use App\Models\Locale\Province;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserEducation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'province_id', 'university_name', 'field_of_study', 'degree', 'start_year', 'end_year'];
    protected $table = 'user_educations';
    protected function casts(): array
    {
        return [
            'start_year' => 'datetime',
            'end_year' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function freelancer()
    {
        return $this->BelongsTo(User::class, 'user_id');
    }
    public function province()
    {
        return $this->belongsTo(Province::class, 'province_id');
    }
}

<?php

namespace App\Models\Locale;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Province extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'country_id'];

    public function cities(): HasMany
    {
        return $this->hasMany(City::class, 'province_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function scopeSearch(Builder $query, null|string $search): void
    {
        if (empty($search)) {
            return;
        }
        $query->where(function ($q) use ($search) {
            $q->where('name', 'LIKE', "%{$search}%");
        });
    }

    public function scopeCountry(Builder $query, ?int $countryId): void
    {
        if ($countryId !== null) {
            $query->where('country_id', $countryId);
        }
    }
}

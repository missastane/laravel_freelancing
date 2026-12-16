<?php

namespace App\Repositories\Eloquent\Locale;

use App\Models\Locale\Country;
use App\Repositories\Contracts\Locale\CountryRepositoryInterface;
use App\Repositories\Eloquent\BaseRepository;
use App\Traits\HasCRUDTrait;
use Illuminate\Database\Eloquent\Collection;

class CountryRepository extends BaseRepository implements CountryRepositoryInterface
{
    use HasCRUDTrait;
    public function __construct(Country $model)
    {
        parent::__construct($model);
    }

    public function countryOption(): Collection
    {
        return $this->model
            ->query()
            ->select('id', 'name', 'code', 'is_active')
            ->active()
            ->orderBy('name')
            ->get();
    }
}
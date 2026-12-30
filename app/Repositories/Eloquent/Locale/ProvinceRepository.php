<?php

namespace App\Repositories\Eloquent\Locale;

use App\Models\Locale\Province;
use App\Repositories\Contracts\Locale\ProvinceRepositoryInterface;
use App\Repositories\Eloquent\BaseRepository;
use App\Traits\HasCRUDTrait;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Collection;

class ProvinceRepository extends BaseRepository implements ProvinceRepositoryInterface
{
    use HasCRUDTrait;
    public function __construct(Province $model)
    {
        parent::__construct($model);
    }

    public function getByCountry(
        int $countryId,
        int $perPage = 15,
        ?string $search = null
    ): Paginator {
        $query = $this->model->newQuery()
            ->where('country_id', $countryId);

        if (!empty($search)) {
            $query->search($search);
        }

        return $query
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function provinceOption(?int $countryId = null): Collection
    {
        return $this->model->query()
            ->country($countryId)
            ->with('country:id,name')
            ->select('id', 'name', 'country_id')
            ->orderBy('name')
            ->get();
    }


}

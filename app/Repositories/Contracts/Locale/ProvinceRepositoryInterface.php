<?php

namespace App\Repositories\Contracts\Locale;

use App\Repositories\Contracts\BaseRepositoryInterface;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Collection;

interface ProvinceRepositoryInterface extends BaseRepositoryInterface
{
    public function getByCountry(
        int $countryId,
        int $perPage = 15,
        ?string $search = null
    ): Paginator;
    public function provinceOption(?int $countryId = null): Collection;
}
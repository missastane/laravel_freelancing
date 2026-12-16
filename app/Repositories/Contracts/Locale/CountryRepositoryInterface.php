<?php

namespace App\Repositories\Contracts\Locale;

use App\Repositories\Contracts\BaseRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

interface CountryRepositoryInterface extends BaseRepositoryInterface
{
    public function countryOption(): Collection;
}
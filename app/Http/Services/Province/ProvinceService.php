<?php

namespace App\Http\Services\Province;

use App\Models\Locale\Province;
use App\Repositories\Contracts\Locale\ProvinceRepositoryInterface;
use Illuminate\Contracts\Pagination\Paginator;

class ProvinceService
{
    public function __construct(
        protected ProvinceRepositoryInterface $provinceRepository
    ) {
    }

    public function getProvinces(
        int $perPage = 15,
        ?string $search = null,
        ?int $countryId = null
    ): Paginator {
        if ($countryId !== null) {
            return $this->provinceRepository->getByCountry(
                countryId: $countryId,
                perPage: $perPage,
                search: $search
            );
        }

        return $this->provinceRepository->all(
            relations: ["country"],
            perPage: $perPage,
            sort: 'name',
            search: $search,
            searchScope: 'search'
        );
    }

    public function provinceOptions(int $countryId = null)
    {
        return $this->provinceRepository->provinceOption($countryId);
    }

    public function showProvince(Province $province): Province
    {
        return $this->provinceRepository->showWithRelations($province, ['country']);
    }

    public function storeProvince(array $data): Province
    {
        return $this->provinceRepository->create($data);
    }

    public function updateProvince(Province $province, array $data)
    {
        $this->provinceRepository->update($province, $data);
        return $province;
    }

    public function deleteProvince(Province $province)
    {
        return $this->provinceRepository->delete($province);
    }
}
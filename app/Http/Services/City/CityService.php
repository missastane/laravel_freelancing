<?php

namespace App\Http\Services\City;

use App\Models\Locale\City;
use App\Models\Locale\Province;
use App\Repositories\Contracts\Locale\CityRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CityService
{
    public function __construct(protected CityRepositoryInterface $cityRepository)
    {
    }

    public function getCities(
        Province $province,
        int $perPage = 15,
        string $search = null
    ): LengthAwarePaginator {
        return $this->cityRepository->getCities($province, $perPage, $search);
    }

    public function searchCity(string $search)
    {
        return $this->cityRepository->searchCity($search);
    }

    public function showCity(City $city)
    {
        return $this->cityRepository->showCity($city);
    }

    public function cityOptions(int $provinceId = null)
    {
        return $this->cityRepository->cityOption($provinceId);
    }

    public function storeCity(array $data): City
    {
        return $this->cityRepository->create($data);
    }

    public function updateCity(City $city, array $data)
    {
        return $this->cityRepository->update($city, $data);
    }

    public function deleteCity(City $city)
    {
        return $this->cityRepository->delete($city);
    }
}
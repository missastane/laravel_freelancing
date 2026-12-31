<?php

namespace App\Http\Services\User;

use App\Repositories\Contracts\Locale\CityRepositoryInterface;
use App\Repositories\Contracts\Locale\CountryRepositoryInterface;
use App\Repositories\Contracts\Locale\ProvinceRepositoryInterface;
use App\Repositories\Contracts\Market\SkillRepositoryInterface;

class OptionsService
{
    public function __construct(
        protected SkillRepositoryInterface $skillRepository,
        protected ProvinceRepositoryInterface $provinceRepository,
        protected CityRepositoryInterface $cityRepository,
        protected CountryRepositoryInterface $countryRepository
    ) {
    }

    public function locationOptions(array $data)
    {
        $countries = $this->countryRepository->countryOption();
        $provinces = $this->provinceRepository->provinceOption($data['country_id'] ?? null);
        $cities = $this->cityRepository->cityOption($data['province_id'] ?? null);
        return [
            'countries' => $countries,
            'provinces' => $provinces,
            'cities' => $cities
        ];
    }

    public function skillOptions()
    {
        return $this->skillRepository->skillOption();
    }

    public function provinceOptions()
    {
        return $this->provinceRepository->provinceOption();
    }
}
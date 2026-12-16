<?php

namespace App\Http\Services\Locale;

use App\Models\Locale\Country;
use App\Repositories\Contracts\Locale\CountryRepositoryInterface;

class CountryService
{
    public function __construct(
        protected CountryRepositoryInterface $countryRepository
    ) {
    }

    public function getCountries(string $search = null, int $perPage = 15)
    {
        $countries = $this->countryRepository->all(search: $search, perPage: $perPage, searchScope: 'search');
        return $countries;
    }

    public function countryOptions()
    {
        return $this->countryRepository->countryOption();
    }

    public function show(Country $country)
    {
        return $this->countryRepository->showWithRelations($country);
    }

    public function strore(array $data)
    {
        return $this->countryRepository->create($data);
    }

    public function update(Country $country, array $data)
    {
        $this->countryRepository->update($country, $data);
        return $country->fresh();
    }

    public function toggleActivation(Country $country)
    {
        $country->is_active = !$country->is_active;
        $country->save();

        $msg = $country->is_active
            ? __('messages.country_activated')
            : __('messages.country_deactivated');

        return [
            'data' => $country->fresh(),
            'message' => $msg,
            'status' => true,
        ];
    }

    public function delete(Country $country)
    {
        return $this->countryRepository->delete($country);
    }


}
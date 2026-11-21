<?php

namespace Okay\Modules\OkayCMS\NovaposhtaCost\DTO;

class NPCitiesCollectionDTO
{
    /**
     * @var NPCityDTO[]
     */
    private array $cities = [];

    /**
     * @return NPCityDTO[]
     */
    public function getCities(): array
    {
        return $this->cities;
    }

    /**
     * @param NPCityDTO $city
     */
    public function setCity(NPCityDTO $city): void
    {
        $this->cities[$city->getRef()] = $city;
    }

    /**
     * @return array
     */
    public function getCitiesRefs(): array
    {
        return array_keys($this->cities);
    }

    public function isEmpty(): bool
    {
        return empty($this->cities);
    }
}
<?php

namespace Okay\Modules\OkayCMS\NovaposhtaCost\DTO;

class NPWarehousesCollectionDTO
{
    /**
     * @var NPWarehouseDTO[]
     */
    private array $warehouses = [];

    public function isEmpty(): bool
    {
        return empty($this->warehouses);
    }

    /**
     * @return NPWarehouseDTO[]
     */
    public function getWarehouses(): array
    {
        return $this->warehouses;
    }

    /**
     * @param NPWarehouseDTO $warehouseDTO
     */
    public function setWarehouse(NPWarehouseDTO $warehouseDTO): void
    {
        $this->warehouses[$warehouseDTO->getRef()] = $warehouseDTO;
    }

    /**
     * @return array
     */
    public function getWarehousesRefs(): array
    {
        return array_keys($this->warehouses);
    }
}
<?php

namespace Okay\Modules\OkayCMS\NovaposhtaCost\DTO;

class NPCityDTO
{
    private const TYPE_PREFIXES = [
        'місто' => 'м.',
        'село' => 'с.',
        'селище' => 'с-ще',
        'селище міського типу' => 'смт',
        'город' => 'г.',
        'поселок' => 'пос.',
        'поселок городского типа' => 'пгт',
    ];

    private string $name;
    private string $nameRu = '';
    private string $ref;

    public function __construct(string $name, string $ref)
    {
        $this->name = $name;
        $this->ref = $ref;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return string
     */
    public function getRef(): string
    {
        return $this->ref;
    }

    /**
     * @return string
     */
    public function getNameRu(): string
    {
        return $this->nameRu;
    }

    /**
     * @param string $nameRu
     */
    public function setNameRu(string $nameRu): void
    {
        $this->nameRu = $nameRu;
    }

    public static function getTypePrefixes(): array
    {
        return array_values(array_unique(self::TYPE_PREFIXES));
    }

    public static function addTypePrefix(string $name, string $type): string
    {
        $prefix = self::TYPE_PREFIXES[mb_strtolower(trim($type))] ?? '';
        return $prefix !== '' ? $prefix . ' ' . $name : $name;
    }
}
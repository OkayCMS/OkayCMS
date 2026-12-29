<?php


namespace Okay\Modules\OkayCMS\NovaposhtaCost\Helpers;


use Okay\Core\EntityFactory;
use Okay\Core\Languages;
use Okay\Core\Settings;
use Okay\Modules\OkayCMS\NovaposhtaCost\Entities\NPCitiesEntity;
use Okay\Modules\OkayCMS\NovaposhtaCost\Entities\NPCostDeliveryDataEntity;

class NPPopularCitiesHelper
{
    const SETTING_COUNT = 'np_popular_cities_count';
    const DEFAULT_COUNT = 5;
    const MAX_COUNT = 15;

    const SETTING_REFS = 'np_popular_cities_list';
    const SETTING_TIME = 'np_popular_cities_list_time';
    const SETTING_NAMES = 'np_popular_cities_names_';
    const CACHE_LIFETIME = 86400;

    const LARGEST_CITIES = [
        ['Київ', 'м. Київ', 'Киев', 'г. Киев'],
        ['Харків', 'м. Харків', 'Харьков', 'г. Харьков'],
        ['Одеса', 'м. Одеса', 'Одесса', 'г. Одесса'],
        ['Дніпро', 'м. Дніпро', 'Днепр', 'г. Днепр'],
        ['Львів', 'м. Львів', 'Львов', 'г. Львов'],
        ['Запоріжжя', 'м. Запоріжжя', 'Запорожье', 'г. Запорожье'],
        ['Кривий Ріг', 'м. Кривий Ріг', 'Кривой Рог', 'г. Кривой Рог'],
        ['Миколаїв', 'м. Миколаїв', 'Николаев', 'г. Николаев'],
        ['Вінниця', 'м. Вінниця', 'Винница', 'г. Винница'],
        ['Полтава', 'м. Полтава', 'Полтава', 'г. Полтава'],
        ['Чернігів', 'м. Чернігів', 'Чернигов', 'г. Чернигов'],
        ['Черкаси', 'м. Черкаси', 'Черкассы', 'г. Черкассы'],
        ['Хмельницький', 'м. Хмельницький', 'Хмельницкий', 'г. Хмельницкий'],
        ['Суми', 'м. Суми', 'Сумы', 'г. Сумы'],
        ['Житомир', 'м. Житомир', 'Житомир', 'г. Житомир'],
    ];

    private EntityFactory $entityFactory;
    private Settings $settings;
    private Languages $languages;

    public function __construct(EntityFactory $entityFactory, Settings $settings, Languages $languages)
    {
        $this->entityFactory = $entityFactory;
        $this->settings = $settings;
        $this->languages = $languages;
    }

    public static function normalizeCount($count): int
    {
        if ($count === null || $count === '' || !is_numeric($count)) {
            return self::DEFAULT_COUNT;
        }
        return min(max((int) $count, 0), self::MAX_COUNT);
    }

    public function getCities(): array
    {
        $count = self::normalizeCount($this->settings->get(self::SETTING_COUNT));
        if ($count === 0) {
            return [];
        }

        return array_slice($this->getCitiesWithNames(), 0, $count);
    }

    private function getCitiesWithNames(): array
    {
        $refs = $this->getRefs();
        if (empty($refs)) {
            return [];
        }

        $namesKey = self::SETTING_NAMES . $this->languages->getLangId();
        $listHash = md5(implode(',', $refs));
        $cached = json_decode((string) $this->settings->get($namesKey), true);
        if (is_array($cached) && isset($cached['cities']) && ($cached['hash'] ?? null) === $listHash) {
            return $cached['cities'];
        }

        $citiesEntity = $this->entityFactory->get(NPCitiesEntity::class);
        $citiesByRef = [];
        foreach ($citiesEntity->find(['ref' => $refs, 'limit' => count($refs)]) as $city) {
            $citiesByRef[$city->ref] = $city;
        }

        $cities = [];
        foreach ($refs as $ref) {
            if (!empty($citiesByRef[$ref]->name)) {
                $cities[] = [
                    'ref' => $ref,
                    'name' => $citiesByRef[$ref]->name,
                ];
            }
        }

        if (!empty($cities)) {
            $this->settings->set($namesKey, json_encode(['hash' => $listHash, 'cities' => $cities]));
        }
        return $cities;
    }

    private function getRefs(): array
    {
        $refs = json_decode((string) $this->settings->get(self::SETTING_REFS), true);
        $time = (int) $this->settings->get(self::SETTING_TIME);
        if (is_array($refs) && time() - $time < self::CACHE_LIFETIME) {
            return $refs;
        }

        $refs = $this->buildRefs();
        if (!empty($refs)) {
            $this->settings->set(self::SETTING_REFS, json_encode($refs));
            $this->settings->set(self::SETTING_TIME, time());
        }
        return $refs;
    }

    private function buildRefs(): array
    {
        $deliveryDataEntity = $this->entityFactory->get(NPCostDeliveryDataEntity::class);
        $refs = array_map('strval', $deliveryDataEntity->getPopularCityRefs(self::MAX_COUNT));

        if (count($refs) < self::MAX_COUNT) {
            $citiesEntity = $this->entityFactory->get(NPCitiesEntity::class);
            foreach (self::LARGEST_CITIES as $names) {
                $ref = $citiesEntity->getRefByNames($names);
                if (!empty($ref) && !in_array($ref, $refs, true)) {
                    $refs[] = $ref;
                }
                if (count($refs) >= self::MAX_COUNT) {
                    break;
                }
            }
        }

        return $refs;
    }
}

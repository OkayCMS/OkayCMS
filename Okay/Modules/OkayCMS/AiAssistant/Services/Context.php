<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Services;

use Okay\Core\Modules\Extender\ExtenderFacade;
use Okay\Entities\CategoriesEntity;

final class Context
{
    public static function enrich(array $request, $record, $factory, array $enabled): array
    {
        $entity = $request['entity'];
        $data = $request['form'];
        if ($record) {
            foreach (array_keys(PromptBuilder::FIELDS) as $name) {
                if (!array_key_exists($name, $data) && in_array($name, $enabled, true)) {
                    $data[$name] = (string)($record->$name ?? '');
                }
            }
            if (!array_key_exists($entity, $data)) {
                $data[$entity] = (string)$record->name;
            }
        }
        if ($entity !== 'brand' && in_array('category_path',$enabled,true)) {
            $id = (int)($data['categoryId'] ?? 0);
            $path = [];
            if ($id > 0) {
                $category = $factory->get(CategoriesEntity::class)->get($id);
                foreach ($category->path ?? [] as $parent) {
                    $path[(int)$parent->id] = $parent->name;
                }
            }
            if ($entity === 'category' && !empty($data['category'])) {
                $path[] = $data['category'];
            }
            $data['category_path'] = implode(' / ', $path);
        }
        return self::normalize($entity, array_intersect_key($data,array_flip($enabled)));
    }

    public static function normalize(string $entity, array $data): array
    {
        foreach (['features'=>30,'variants'=>10] as $name=>$max) {
            if (isset($data[$name])) {
                $data[$name] = implode("\n",array_slice(explode("\n",$data[$name]),0,$max));
            }
        }
        return ExtenderFacade::execute(__METHOD__, $data, func_get_args());
    }
}

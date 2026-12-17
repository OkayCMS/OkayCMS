<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Services;

final class Configuration
{
    public static function defaults(string $lang): array
    {
        $locale = ['ru'=>0,'uk'=>1,'ua'=>1,'en'=>2][strtolower(substr($lang,0,2))] ?? 2;
        $lines = [
            ['Пиши точно и понятно. Не добавляй неподтверждённые свойства и гарантии.',
             'Пиши точно й зрозуміло. Не додавай непідтверджені властивості та гарантії.',
             'Write clearly. Do not invent specifications, guarantees or claims.'],
            ['Кратко опиши назначение и особенности','Стисло опиши призначення та особливості','Summarize purpose and features'],
            ['Объясни назначение и критерии выбора','Поясни призначення та критерії вибору','Explain the purpose and selection criteria'],
            ['Создай лаконичный SEO-заголовок','Створи стислий SEO-заголовок','Write a concise SEO title'],
            ['Создай метаописание в 1–2 предложениях','Створи метаопис у 1–2 реченнях','Write a meta description in 1–2 sentences'],
            ['Подбери ключевые слова через запятую','Підбери ключові слова через кому','List relevant keywords separated by commas'],
        ];
        $out = ['ai_system_message'=>$lines[0][$locale]];
        foreach (PromptBuilder::ENTITIES as $entity=>$permission) {
            $i = 1;
            foreach (PromptBuilder::FIELDS as $field=>$suffix) {
                $out[PromptBuilder::template($entity,$field)] = $lines[$i++][$locale].' — {$'.$entity.'}';
            }
        }
        return $out;
    }

    public static function read($settings, string $lang): array
    {
        $values = self::defaults($lang) + [
            'open_ai_model'=>'', 'open_ai_max_tokens'=>2048, 'open_ai_temperature'=>'',
            'open_ai_frequency_penalty'=>'','open_ai_presence_penalty'=>'',
            'ai_assistant_effort'=>'','ai_assistant_verbosity'=>'','site_name'=>'',
            'ai_assistant_sources'=>array_values(array_diff(PromptBuilder::SOURCES,['sku','price','currency','shop_name'])),
        ];
        foreach ($values as $key=>$default) {
            $values[$key] = $settings->get($key) ?? $default;
        }
        return $values;
    }
}

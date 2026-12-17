<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Services;

use RuntimeException;

final class ModelCatalog
{
    public const RANGES = [
        'open_ai_max_tokens'=>[16, 16384], 'open_ai_temperature'=>[0, 2],
        'open_ai_frequency_penalty'=>[-2, 2], 'open_ai_presence_penalty'=>[-2, 2],
    ];

    public static function profile(string $model): string
    {
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9:_.-]{0,190}$/D', $model)) {
            throw new RuntimeException('model');
        }
        if (class_exists(\Okay\Core\Modules\Extender\ExtenderFacade::class)) {
            $profiles = self::profiles();
            if (isset($profiles[$model]) && in_array($profiles[$model], ['chat','text','reasoning','custom'], true)) {
                return $profiles[$model];
            }
        }
        if (in_array($model, ['gpt-3.5-turbo','gpt-4','gpt-4-turbo','gpt-4-32k'], true)) {
            return 'chat';
        }
        if (in_array($model, ['gpt-4o','gpt-4o-mini','gpt-4.1','gpt-4.1-mini','gpt-4.1-nano'], true)) {
            return 'text';
        }
        if (in_array($model, ['gpt-6.2-sol','gpt-6-luna','gpt-6.3-astra','gpt-5-mini','gpt-5'], true)) {
            return 'reasoning';
        }
        return 'custom';
    }

    public static function profiles(): array
    {
        return \Okay\Core\Modules\Extender\ExtenderFacade::execute(__METHOD__, [], []);
    }

    public static function options(string $profile, array $values): array
    {
        $options = [];
        foreach (self::RANGES as $key => [$min, $max]) {
            $value = $values[$key] ?? '';
            if ($value === '') {
                continue;
            }
            $limit = $key === 'open_ai_max_tokens';
            if (!$limit && $profile !== 'chat' && !($profile === 'text' && $key === 'open_ai_temperature')) {
                continue;
            }
            if (!is_numeric($value) || $value < $min || $value > $max ||
                ($limit && !ctype_digit((string)$value))) {
                throw new RuntimeException('invalid');
            }
            $name = $limit && $profile !== 'chat' ? 'max_output_tokens' : substr($key, 8);
            $options[$name] = $limit ? (int)$value : (float)$value;
        }
        if ($profile === 'reasoning') {
            foreach (['effort'=>'reasoning', 'verbosity'=>'text'] as $key => $group) {
                $value = $values['ai_assistant_'.$key] ?? '';
                if ($value === '') {
                    continue;
                }
                if (!in_array($value, ['low','medium','high'], true)) {
                    throw new RuntimeException('invalid');
                }
                $options[$group][$key] = $value;
            }
        }
        return $options;
    }

    public static function payload(string $model, string $instructions, string $input, array $values): array
    {
        $profile = self::profile($model);
        $body = ['model'=>$model, 'stream'=>true, 'store'=>false] + self::options($profile, $values);
        if ($profile === 'chat') {
            $body['messages'] = [['role'=>'system','content'=>$instructions], ['role'=>'user','content'=>$input]];
        } else {
            $body['instructions'] = $instructions;
            $body['input'] = $input;
        }
        return $body;
    }
}

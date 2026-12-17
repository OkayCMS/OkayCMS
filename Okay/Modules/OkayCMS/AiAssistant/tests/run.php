<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Tests;

use Okay\Modules\OkayCMS\AiAssistant\Providers\ProviderInterface;
use Okay\Modules\OkayCMS\AiAssistant\Providers\Stream;
use Okay\Modules\OkayCMS\AiAssistant\Services\Configuration;
use Okay\Modules\OkayCMS\AiAssistant\Services\GenerationService;
use Okay\Modules\OkayCMS\AiAssistant\Services\ModelCatalog;
use Okay\Modules\OkayCMS\AiAssistant\Services\PromptBuilder;
use Okay\Modules\OkayCMS\AiAssistant\Services\Transition;

if (PHP_SAPI !== 'cli' && !defined('AI_TEST_RUNTIME')) {
    exit;
}
foreach (['Providers/ProviderInterface','Providers/Stream','Services/Configuration','Services/ModelCatalog',
          'Services/PromptBuilder','Services/Transition','Services/GenerationService'] as $path) {
    require_once dirname(__DIR__).'/'.$path.'.php';
}
function check($condition, string $msg): void
{
    if (!$condition) {
        throw new \Exception($msg);
    }
}

final class Fake implements ProviderInterface
{
    public function models(): array { return []; }
    public function stream(array $payload, callable $emit): void
    {
        check($payload['store'] === false && $payload['stream'], 'stream');
        check(strpos(json_encode($payload), 'SECRET') === false, 'disabled input');
        $emit('Новий');
        $emit(' текст');
    }
}
$sets = [];
foreach (['en','ua','ru'] as $langId) {
    $lang = [];
    require dirname(__DIR__).'/Backend/lang/'.$langId.'.php';
    $sets[] = array_keys($lang);
    check(count(Configuration::defaults($langId)) === 16, 'defaults');
}
check($sets[0] === $sets[1] && $sets[1] === $sets[2], 'languages');
$values = Configuration::defaults('uk') + ['open_ai_model'=>'gpt-4o-mini',
    'ai_assistant_sources'=>['product','category','brand'], 'open_ai_temperature'=>'0'];
$count = 0;
foreach (PromptBuilder::ENTITIES as $entity=>$permission) {
    foreach (PromptBuilder::FIELDS as $field=>$suffix) {
        foreach (PromptBuilder::ACTIONS as $action=>$label) {
            $input = ['entity'=>$entity,'field'=>$field,'action'=>$action,'source'=>'Текст',
                'form'=>[$entity=>'Name', 'sku'=>'SECRET'], 'instruction'=>$action === 'custom' ? 'Improve' : ''];
            $events = [];
            (new GenerationService())->run(new Fake(), $input, $values, 'uk', 'en', static function ($event,$value) use (&$events) {
                $events[$event] = $value;
            });
            check($events['done'] === 'Новий текст', 'final');
            ++$count;
        }
    }
}
check($count === 135, 'actions');
check(ModelCatalog::options('text',$values)['temperature'] === 0.0, 'zero');
check(!isset(ModelCatalog::options('custom',$values)['temperature']), 'unknown model');
check(ModelCatalog::options('chat',['open_ai_max_tokens'=>'100'])['max_tokens'] === 100, 'chat');
check(ModelCatalog::options('reasoning',['ai_assistant_effort'=>'low'])['reasoning']['effort'] === 'low','reasoning');
check(Transition::permissions('open_ai,settings') === 'open_ai,settings,ai_assistant_settings,ai_assistant_generate','migration');
check(Transition::permissions('open_ai,ai_assistant_generate') === 'open_ai,ai_assistant_generate','idempotent');
check(Transition::permissions('products') === 'products','restricted');
foreach ([false,true] as $chat) {
    $out = '';
    $parser = new Stream($chat, static function ($delta) use (&$out) { $out .= $delta; });
    $events = $chat ? ['{"choices":[{"delta":{"content":"Тест 🐈"},"finish_reason":"stop"}]}','[DONE]']
        : ['{"type":"response.output_text.delta","delta":"Тест 🐈"}','{"type":"response.completed"}'];
    $raw = "data: ".implode("\r\n\r\ndata: ",$events)."\r\n\r\n";
    foreach (str_split($raw) as $byte) {
        $parser->push($byte);
    }
    $parser->finish();
    check($out === 'Тест 🐈', 'bytes');
}
try {
    (new Stream(false, static function () {}))->finish();
    check(false, 'truncated');
} catch (\RuntimeException $e) { check($e->getMessage() === 'incomplete','truncated error'); }
$input['source'] = '<p>ABC-123</p>';
$input['action'] = 'translate';
$input['instruction'] = '';
$builder = new PromptBuilder();
[, $encoded] = $builder->build($input,$values,'uk','en');
check($builder->finish(json_decode($encoded,true)['source'],'description') === $input['source'],'markers');
try {
    $builder->finish('lost', 'description');
    check(false, 'translation');
} catch (\RuntimeException $e) { check($e->getMessage() === 'incomplete', 'marker error'); }
echo "PASS: $count combinations, SSE, permissions, options, templates and markers\n";

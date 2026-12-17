<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Backend\Controllers;

use Okay\Modules\OkayCMS\AiAssistant\Services\Configuration;
use Okay\Modules\OkayCMS\AiAssistant\Services\GenerationService;
use Okay\Modules\OkayCMS\AiAssistant\Services\PromptBuilder;
use Okay\Modules\OkayCMS\AiAssistant\Services\Guard;
use Okay\Modules\OkayCMS\AiAssistant\Providers\OpenAiProvider;
use Okay\Modules\OkayCMS\AiAssistant\Services\Context;
use RuntimeException;

class AiGenerateAdmin extends Endpoint
{
    protected const TRANSLATE = false;

    public function fetch()
    {
        $requestId = '';
        $send = static function ($event, $value) use (&$requestId) {
            $value = ['requestId'=>$requestId, 'value'=>$value];
            echo 'event: '.$event."\ndata: ".json_encode($value, JSON_THROW_ON_ERROR)."\n\n";
            if (ob_get_level() && ob_get_length()) {
                @ob_flush();
            }
            flush();
        };
        try {
            $this->authorize(static::TRANSLATE ? 'translate' : 'generate');
            $raw = $_POST['payload'] ?? '';
            if (!is_string($raw) || strlen($raw) > 196608) {
                throw new RuntimeException('limit');
            }
            $r = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
            $requestId = $r['requestId'] ?? '';
            if (!is_string($requestId) || !preg_match('/^[a-f0-9]{32}$/D',$requestId)) {
                throw new RuntimeException('invalid');
            }
            $entity = $r['entity'] ?? '';
            $field = $r['field'] ?? '';
            $language = (int)$this->languages->getLangId();
            if (!isset(PromptBuilder::ENTITIES[$entity], PromptBuilder::FIELDS[$field], PromptBuilder::ACTIONS[$r['action']])
                || !in_array(PromptBuilder::ENTITIES[$entity], $this->manager->permissions, true)
                || static::TRANSLATE !== ($r['action'] === 'translate')
                || !is_array($r['form'] ?? null) || !preg_match('/^[a-zA-Z0-9-]{8,80}$/D',$r['draft'] ?? '')) {
                throw new RuntimeException('denied');
            }
            $r['contentLanguageId'] = $language;
            $id = $r['entityId'] ?? null;
            if ($id !== null && (!is_int($id) || $id <= 0)) {
                throw new RuntimeException('invalid');
            }
            $r['entityId'] = $id;
            $guard = new Guard();
            $guard->acquire((int)$this->manager->id, $r);
            $from = '';
            $sourceId = (int)($r['sourceLanguageId'] ?? 0);
            if (static::TRANSLATE) {
                $from = (string)$this->languages->getLangLabel($sourceId);
                if (!$from || $language === $sourceId) {
                    throw new RuntimeException('invalid');
                }
            }
            if ($id) {
                $classes = ['product'=>\Okay\Entities\ProductsEntity::class, 'brand'=>\Okay\Entities\BrandsEntity::class,
                    'category'=>\Okay\Entities\CategoriesEntity::class];
                try {
                    if (static::TRANSLATE && trim($r['source'] ?? '') === '') {
                        $this->languages->setLangId($sourceId);
                    }
                    $record = $this->entityFactory->get($classes[$entity])->get($id);
                    if (!$record) {
                        throw new RuntimeException('denied');
                    }
                    if (static::TRANSLATE && trim($r['source'] ?? '') === '') {
                        $r['source'] = (string)($record->$field ?? '');
                    }
                } finally {
                    $this->languages->setLangId($language);
                }
            }
            $lang = (string)$this->languages->getLangLabel();
            $values = Configuration::read($this->settings, $lang);
            if (!static::TRANSLATE) {
                $r['form'] = Context::enrich($r, $record ?? null, $this->entityFactory, $values['ai_assistant_sources']);
            }
            $provider = new OpenAiProvider((string)$this->settings->get('open_ai_api_key'));
            session_write_close();
            header('Content-Type: text/event-stream; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Accel-Buffering: no');
            $send('start', '');
            (new GenerationService())->run($provider, $r, $values, $lang, $from, $send);
        } catch (\Throwable $error) {
            $code = $this->failure($error);
            if (!headers_sent()) {
                http_response_code(['busy'=>409,'denied'=>403][$code] ?? 400);
                unset($guard);
                $this->reply(['error'=>$code]);
            }
            $send('error', $code);
        } finally {
            unset($guard);
        }
        exit;
    }
}

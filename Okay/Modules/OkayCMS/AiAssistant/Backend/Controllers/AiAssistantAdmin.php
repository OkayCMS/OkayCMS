<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Backend\Controllers;

use Okay\Modules\OkayCMS\AiAssistant\Providers\OpenAiProvider;
use Okay\Modules\OkayCMS\AiAssistant\Services\Configuration;
use Okay\Modules\OkayCMS\AiAssistant\Services\ModelCatalog;
use Okay\Modules\OkayCMS\AiAssistant\Services\PromptBuilder;
use Okay\Core\BackendTranslations;
use RuntimeException;

final class AiAssistantAdmin extends Endpoint
{
    public function fetch(BackendTranslations $btr)
    {
        $lang = (string)$this->languages->getLangLabel();
        $settings = $this->settings;
        $values = Configuration::read($settings, $lang);
        $key = (string)$settings->get('open_ai_api_key');
        $cache = (array)$settings->get('ai_assistant_models');
        if (!$key || ($cache['revision'] ?? '') !== hash('sha256', $key)) {
            $cache = [];
        }
        if ($this->request->method('POST')) {
            try {
                $this->authorize('settings');
                $op = $_POST['op'] ?? '';
                if ($op === 'replace' || $op === 'delete') {
                    $new = $op === 'delete' ? '' : trim($_POST['new_key'] ?? '');
                    if ($op === 'replace') {
                        new OpenAiProvider($new);
                    }
                    $settings->set('open_ai_api_key', $new);
                    $settings->set('ai_assistant_models', []);
                } elseif ($op === 'models' || $op === 'refresh') {
                    if ($op === 'refresh' || ($cache['time'] ?? 0) < time()-86400) {
                        $models = (new OpenAiProvider($key))->models();
                        $settings->set('ai_assistant_models', [
                            'revision'=>hash('sha256',$key), 'time'=>time(), 'ids'=>$models,
                        ]);
                    }
                } elseif ($op === 'probe') {
                    $id = trim($_POST['open_ai_model'] ?? '');
                    $guard = new \Okay\Modules\OkayCMS\AiAssistant\Services\Guard();
                    $guard->acquire((int)$this->manager->id, ['entity'=>'probe','entityId'=>1,
                        'contentLanguageId'=>0,'field'=>'model','requestId'=>bin2hex(random_bytes(16))]);
                    $output = '';
                    (new OpenAiProvider($key))->stream(ModelCatalog::payload($id, 'Reply OK.', 'OK', ['open_ai_max_tokens'=>256]),
                        static function ($text) use (&$output) { $output .= $text; });
                    if (!trim($output)) {
                        throw new RuntimeException('empty');
                    }
                } elseif ($op === 'save') {
                    $this->saveForm($values, $lang);
                } else {
                    throw new RuntimeException('invalid');
                }
                $summary = $op === 'delete' ? $btr->ai_assistant_missing : $btr->ai_assistant_stored;
                $items = [];
                if ($op === 'refresh') {
                    foreach ($models as $id) {
                        $items[] = ['id'=>$id, 'profile'=>ModelCatalog::profile($id)];
                    }
                    $summary .= ' · '.date('Y-m-d H:i');
                }
                $this->reply(['ok'=>true, 'models'=>$items, 'summary'=>$summary]);
            } catch (\Throwable $error) {
                $this->reply(['error'=>$this->failure($error)]);
            }
        }
        $profiles = [];
        foreach (array_merge($cache['ids'] ?? [], [$values['open_ai_model']]) as $model) {
            if ($model !== '') {
                try {
                    $profiles[$model] = ModelCatalog::profile($model);
                } catch (RuntimeException $ignored) {
                    continue;
                }
            }
        }
        $this->design->assign('aa', $values);
        $this->design->assign('aa_key', $key !== '');
        $this->design->assign('aa_models', $cache['ids'] ?? []);
        $this->design->assign('aa_profiles', $profiles);
        $this->design->assign('aa_date', $cache ? date('Y-m-d H:i', $cache['time']) : '');
        $this->design->assign('aa_stale', ($cache['time'] ?? 0) < time()-86400);
        $this->design->assign('aa_defaults', Configuration::defaults($lang));
        $this->response->setContent($this->design->fetch('settings.tpl'));
    }

    private function saveForm(array $values, string $lang): void
    {
        $model = trim($_POST['open_ai_model'] ?? '');
        $profile = ModelCatalog::profile($model);
        $changes = ['open_ai_model'=>$model];
        foreach (array_merge(array_keys(ModelCatalog::RANGES), ['ai_assistant_effort','ai_assistant_verbosity']) as $name) {
            if (isset($_POST[$name])) {
                $changes[$name] = trim($_POST[$name]);
            }
        }
        ModelCatalog::options($profile, $changes + $values);
        $changes['ai_assistant_sources'] = array_values(array_intersect(PromptBuilder::SOURCES, $_POST['sources'] ?? []));
        $templates = [];
        foreach (Configuration::defaults($lang) as $name=>$default) {
            if (isset($_POST[$name])) {
                $value = str_replace("\r\n", "\n", $_POST[$name]);
                if (!is_string($value) || mb_strlen($value) > 16000) {
                    throw new RuntimeException('limit');
                }
                if ($value !== str_replace("\r\n", "\n", $values[$name])) {
                    $templates[$name] = $value;
                }
            }
        }
        foreach ($changes as $name=>$value) {
            if ($value !== $values[$name]) {
                $this->settings->set($name, $value);
            }
        }
        foreach ($templates as $name=>$value) {
            $this->settings->update($name, $value);
        }
    }
}

<?php


namespace Okay\Modules\OkayCMS\NovaposhtaCost\Backend\Controllers;


use Okay\Admin\Controllers\IndexAdmin;
use Okay\Core\BackendTranslations;
use Okay\Core\Response;
use Okay\Entities\CurrenciesEntity;
use Okay\Entities\PaymentsEntity;
use Okay\Modules\OkayCMS\NovaposhtaCost\Backend\Helpers\NPBackendHelper;
use Okay\Modules\OkayCMS\NovaposhtaCost\Backend\Requests\NPBackendRequest;
use Okay\Modules\OkayCMS\NovaposhtaCost\Entities\NPDeliveryTypesEntity;
use Okay\Modules\OkayCMS\NovaposhtaCost\Entities\NPWarehousesEntity;
use Okay\Modules\OkayCMS\NovaposhtaCost\Helpers\NPApiHelper;
use Okay\Modules\OkayCMS\NovaposhtaCost\Helpers\NPBackgroundLauncher;
use Okay\Modules\OkayCMS\NovaposhtaCost\Helpers\NPCacheHelper;
use Okay\Modules\OkayCMS\NovaposhtaCost\Helpers\NPPopularCitiesHelper;
use Okay\Modules\OkayCMS\NovaposhtaCost\Init\Init;

class NovaposhtaCostAdmin extends IndexAdmin
{
    const START_TIMEOUT = 90;
    const RUNNING_TIMEOUT = 600;

    public function fetch(
        PaymentsEntity $paymentsEntity,
        CurrenciesEntity $currenciesEntity,
        NPWarehousesEntity $warehousesEntity,
        NPCacheHelper $cacheHelper,
        NPBackendRequest $backendRequest,
        NPDeliveryTypesEntity $deliveryTypesEntity,
        NPBackendHelper $backendHelper,
        NPApiHelper $apiHelper,
        NPBackgroundLauncher $launcher
    ) {
        if ($this->request->method('POST')) {
            $this->settings->set('newpost_key', $this->request->post('newpost_key'));
            $this->settings->set('np_api_key_error', false);
            $this->settings->set('newpost_city', $this->request->post('newpost_city'));
            $this->settings->set('newpost_weight', str_replace(',', '.', (string) $this->request->post('newpost_weight')));
            $this->settings->set('newpost_volume', str_replace(',', '.', (string) $this->request->post('newpost_volume')));
            $this->settings->set('newpost_use_volume', $this->request->post('newpost_use_volume'));
            $this->settings->set('newpost_use_assessed_value', $this->request->post('newpost_use_assessed_value'));
            $this->settings->set(
                NPPopularCitiesHelper::SETTING_COUNT,
                NPPopularCitiesHelper::normalizeCount($this->request->post(NPPopularCitiesHelper::SETTING_COUNT))
            );
            $this->settings->set(
                NPCacheHelper::AUTO_UPDATE_DAYS,
                NPCacheHelper::normalizeAutoUpdateDays($this->request->post('np_auto_update_days', 'int'))
            );
            $this->settings->set(
                NPCacheHelper::AUTO_UPDATE_TIME,
                NPCacheHelper::normalizeAutoUpdateTime($this->request->post('np_auto_update_time'))
            );

            $launcher->savePath($this->request->post('np_php_path'));

            $deliveryTypes = $backendRequest->postDeliveryTypes();
            $backendHelper->updateDeliveryTypes($deliveryTypes);

            $apiHelper->checkApiKey();

            $this->design->assign('message_success', 'saved');
        }

        $paymentMethods = $paymentsEntity->find();
        $this->design->assign('payment_methods', $paymentMethods);

        // Валюта, необхідна для роботи модуля
        $this->design->assign('uah_currency', $currenciesEntity->findOne(['code' => 'UAH']));

        $lastUpdateDate = $warehousesEntity->order('updated_at_ASC')->cols(['updated_at'])->findOne();
        $this->design->assign('last_update_date', $lastUpdateDate);

        $this->design->assign('warehousesTypesDTO', $cacheHelper->getUpdatedWarehousesTypes());
        $this->design->assign('deliveryTypes', $deliveryTypesEntity->find());
        $this->design->assign('countWarehousesByTypes', $warehousesEntity->countByTypes());
        $this->design->assign('np_run_command', $launcher->getRunCommand());
        $this->design->assign('np_run_script', $launcher->getRunScript());
        $this->design->assign('np_php_auto', $launcher->getAutoPhp());
        $this->design->assign('np_php_detected', $launcher->getDetectedPhp());
        $this->design->assign('np_php_path', $launcher->getCustomPath());
        $this->design->assign('np_cron_command', $launcher->getCronCommand(
            (string) $this->settings->get(NPCacheHelper::AUTO_UPDATE_TIME),
            (int) $this->settings->get(NPCacheHelper::AUTO_UPDATE_DAYS)
        ));

        $this->response->setContent($this->design->fetch('novaposhta_cost.tpl'));
    }

    public function getCronProgress(NPCacheHelper $cacheHelper, BackendTranslations $backendTranslations): Response
    {
        $progress = $cacheHelper->getProgress();

        if (empty($progress)) {
            return $this->response->setContent(json_encode(['kind' => 'none', 'busy' => false]), RESPONSE_JSON);
        }

        $kind = $progress['state'] ?? 'none';
        $age = time() - (int) ($progress['updated'] ?? 0);

        if ($kind === 'starting') {
            $failed = $age > self::START_TIMEOUT;
            return $this->response->setContent(json_encode([
                'kind' => $failed ? 'error' : 'starting',
                'busy' => !$failed,
                'title' => $backendTranslations->getTranslation($failed ? 'np_update_start_failed' : 'np_update_starting'),
                'detail' => '',
                'percent' => null,
            ]), RESPONSE_JSON);
        }

        $typeName = $progress['type'] === Init::UPDATE_TYPE_CITIES
            ? $backendTranslations->getTranslation('np_update_type_cities')
            : $backendTranslations->getTranslation('np_update_type_warehouses');
        $updated = date('d.m.Y H:i:s', (int) ($progress['updated'] ?? 0));

        if ($kind === 'running' && $age > self::RUNNING_TIMEOUT) {
            $kind = 'stalled';
        }

        $detail = '';
        if ($kind === 'running' || $kind === 'stalled') {
            $parts = [];
            if (!empty($progress['step'])) {
                $parts[] = $progress['step'];
            }
            if ((int) $progress['steps_total'] > 1) {
                $parts[] = sprintf(
                    $backendTranslations->getTranslation('np_cron_progress_step'),
                    (int) $progress['step_index'] + 1,
                    (int) $progress['steps_total']
                );
            }
            $parts[] = sprintf($backendTranslations->getTranslation('np_cron_progress_page'), (int) $progress['page']);
            $detail = implode(', ', $parts);
        }

        $title = '';
        if ($kind === 'running') {
            $title = sprintf($backendTranslations->getTranslation('np_cron_progress_running'), $typeName);
        } elseif ($kind === 'stalled') {
            $title = sprintf($backendTranslations->getTranslation('np_cron_progress_stalled'), $typeName, $updated);
        } elseif ($kind === 'done') {
            $title = sprintf($backendTranslations->getTranslation('np_cron_progress_done'), $typeName, $updated);
        } elseif ($kind === 'error') {
            $title = sprintf($backendTranslations->getTranslation('np_cron_progress_error'), $typeName, $updated);
            $detail = (string) ($progress['message'] ?? '');
        }

        return $this->response->setContent(json_encode([
            'kind' => $kind,
            'busy' => $kind === 'running',
            'title' => $title,
            'detail' => $detail,
            'percent' => $progress['percent'] ?? null,
            'updated_text' => $kind === 'done' && $progress['type'] !== Init::UPDATE_TYPE_CITIES
                ? date('d.m.Y H:i', (int) ($progress['updated'] ?? 0))
                : '',
        ]), RESPONSE_JSON);
    }

    public function startUpdate(
        NPCacheHelper $cacheHelper,
        NPBackgroundLauncher $launcher,
        BackendTranslations $backendTranslations
    ): Response {
        if ($this->isUpdateRunning($cacheHelper)) {
            $message = 'np_update_already_running';
        } elseif ($launcher->launch()) {
            $this->settings->set(NPCacheHelper::PROGRESS_SETTING, json_encode([
                'state' => 'starting',
                'type' => Init::UPDATE_TYPE_CITIES,
                'updated' => time(),
            ]));
            $message = 'np_update_started';
        } else {
            $message = 'np_update_launch_failed';
        }

        return $this->response->setContent(json_encode([
            'error' => $message === 'np_update_launch_failed',
            'message' => $backendTranslations->getTranslation($message),
        ]), RESPONSE_JSON);
    }

    private function isUpdateRunning(NPCacheHelper $cacheHelper): bool
    {
        $progress = $cacheHelper->getProgress();
        $age = time() - (int) ($progress['updated'] ?? 0);
        $state = $progress['state'] ?? '';
        return ($state === 'running' && $age <= self::RUNNING_TIMEOUT)
            || ($state === 'starting' && $age <= self::START_TIMEOUT);
    }
}

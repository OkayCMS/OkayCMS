<?php


namespace Okay\Modules\OkayCMS\AutoDeploy\Backend\Controllers;


use Okay\Admin\Controllers\IndexAdmin;
use Okay\Core\Request;
use Okay\Core\Response;
use Okay\Core\Translit;
use Okay\Modules\OkayCMS\AutoDeploy\Helpers\DeployHelper;

class AutoDeployAdmin extends IndexAdmin
{
    public function fetch(DeployHelper $deployHelper)
    {
        if (!$this->allowed('auto_deploy_run')) {
            $this->response->setContent('<button type="button" class="btn fn_ad_open">AutoDeploy</button>');
            return;
        }
        if (!$this->settings->get('deploy_build_key')) {
            $this->settings->set('deploy_build_key', bin2hex(random_bytes(32)));
        }
        $this->design->assign('new_migrations', $deployHelper->getNewMigrations());
        $this->response->setContent($this->design->fetch('auto_deploy.tpl'));
    }

    private function allowed($permission)
    {
        return in_array($permission, (array)$this->manager->permissions, true);
    }

    private function authorize($permission = 'auto_deploy_run')
    {
        if (!$this->request->method('POST') || !session_id() ||
            $this->request->post('session_id') !== session_id() ||
            !$this->allowed('auto_deploy') || !$this->allowed($permission)) {
            $this->json(['ok' => false, 'status' => 'denied']);
            return false;
        }
        return true;
    }

    private function json($data)
    {
        $this->response->setContent(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE), RESPONSE_JSON);
    }

    public function getLog(DeployHelper $deployHelper)
    {
        if ($this->authorize('auto_deploy')) {
            $this->json($deployHelper->logs($this->request->post('id'), $this->request->post('offset')));
        }
    }

    public function closeLog(DeployHelper $deployHelper)
    {
        if ($this->authorize()) {
            $id = (string)$this->request->post('id');
            $this->json($deployHelper->removeLogs($id === '*' ? '' : $id));
        }
    }

    public function clearLog(DeployHelper $deployHelper)
    {
        if ($this->authorize()) {
            $this->json($deployHelper->removeLogs('*'));
        }
    }

    public function createMigration(DeployHelper $deployHelper)
    {
        if (!$this->authorize()) { return; }
        $result = false;
        
        if ($migrationName = $this->request->post('migration_name')) {
            $migrationName = str_replace(' ', '_', $migrationName);
            $migrationName = Translit::translit($migrationName);
            $result = $deployHelper->createMigration($migrationName);
        }
        
        $this->response->setContent(json_encode($result), RESPONSE_JSON);
    }
    
    public function saveChannel()
    {
        if (!$this->authorize()) { return; }
        $this->settings->set('deploy_build_channel', $this->request->post('channel'));
        $this->response->setContent(true, RESPONSE_JSON);
    }
    
    public function saveHeaderButton()
    {
        if (!$this->authorize()) { return; }

        $this->settings->set('deploy_show_header_button', $this->request->post('show', 'int') ? 1 : 0);
        $this->response->setContent(json_encode(['ok' => true]), RESPONSE_JSON);
    }

    public function executeMigrations(DeployHelper $deployHelper)
    {
        if ($this->authorize()) {
            $this->json($deployHelper->locked(static function () use ($deployHelper) {
                $deployHelper->executeMigrations();
                return ['ok' => true];
            }));
        }
    }

    public function updateProject(DeployHelper $deployHelper)
    {
        if (!$this->authorize()) { return; }
        $token = (string)$this->request->post('confirm');
        if ($token !== '' && !$this->authorize('auto_deploy_force')) { return; }
        $branch = $deployHelper->getBranch($this->settings->get('deploy_build_channel'));
        if (!$branch) {
            $this->json(['ok' => false, 'status' => 'failed']);
            return;
        }
        ignore_user_abort(true);
        set_time_limit(0);
        session_write_close();
        $this->json($deployHelper->updateProject($branch, 'admin:'.$this->manager->login, $token));
    }
}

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
        $currentBuildKey = $this->settings->get('deploy_build_key');
        if (empty($currentBuildKey)) {
            $this->settings->set('deploy_build_key', md5(microtime()));
        }
        
        $this->design->assign('new_migrations', $deployHelper->getNewMigrations());
        $this->design->assign('deploy_conflicts', $deployHelper->getConflicts());
        $this->design->assign('deploy_divergence', $deployHelper->getDivergence());

        $this->response->setContent($this->design->fetch('auto_deploy.tpl'));
    }

    public function takeRepositoryVersion(DeployHelper $deployHelper)
    {
        if (!$this->request->method('POST')) {
            $this->response->setContent(json_encode(['error' => 'post_required']), RESPONSE_JSON);
            return;
        }

        $result = $deployHelper->takeRepositoryVersion((bool)$this->request->post('keep_copies'));

        $this->response->setContent(json_encode($result), RESPONSE_JSON);
    }

    public function getLog(DeployHelper $deployHelper)
    {
        $this->response->setContent(json_encode(['entries' => $deployHelper->getLogEntries()]), RESPONSE_JSON);
    }

    public function closeLog(DeployHelper $deployHelper)
    {
        if ($this->request->method('POST')) {
            $deployHelper->closeLogEntry((string)$this->request->post('id'));
        }

        $this->response->setContent(json_encode(['ok' => true]), RESPONSE_JSON);
    }

    public function clearLog()
    {
        if (!$this->request->method('POST')) {
            $this->response->setContent(json_encode(['error' => 'post_required']), RESPONSE_JSON);
            return;
        }

        $this->settings->set('deploy_last_status_text', '');
        $this->settings->set('deploy_last_time', '');
        $this->response->setContent(json_encode(['ok' => true]), RESPONSE_JSON);
    }

    public function createMigration(DeployHelper $deployHelper)
    {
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
        $this->settings->set('deploy_build_channel', $this->request->post('channel'));
        $this->response->setContent(true, RESPONSE_JSON);
    }
    
    public function saveHeaderButton()
    {
        if (!$this->request->method('POST') || $this->request->post('session_id') !== session_id()) {
            $this->response->setContent(json_encode(['error' => 'session_expired']), RESPONSE_JSON);
            return;
        }

        $this->settings->set('deploy_show_header_button', $this->request->post('show', 'int') ? 1 : 0);
        $this->response->setContent(json_encode(['ok' => true]), RESPONSE_JSON);
    }

    public function executeMigrations(DeployHelper $deployHelper)
    {
        $deployHelper->executeMigrations();
        $this->response->setContent(true, RESPONSE_JSON);
    }
    
    public function updateProject(DeployHelper $deployHelper)
    {
        $channel = $this->settings->get('deploy_build_channel');
        if ($this->request->post('update') && $channel) {
            ignore_user_abort(true);
            set_time_limit(0);
            session_write_close();
            $deployHelper->updateProject($channel);
        }

        if ($this->request->post('ajax')) {
            $conflicts  = $deployHelper->getConflicts();
            $divergence = $deployHelper->getDivergence();
            $dialog     = '';
            if ($conflicts['untracked'] || $conflicts['modified'] || $divergence['diverged']) {
                $this->design->assign('adConflicts', $conflicts);
                $this->design->assign('adDiverged', $divergence);
                $dialog = $this->design->fetch('deploy_conflicts.tpl');
            }

            $this->response->setContent(json_encode([
                'ok'     => (bool)$channel,
                'log'    => (string)$this->settings->get('deploy_last_status_text'),
                'time'   => $deployHelper->getLastDeployTime(),
                'dialog' => $dialog,
            ]), RESPONSE_JSON);
            return;
        }

        Response::redirectTo(Request::getDomainWithProtocol() . $this->request->url(['controller' => 'OkayCMS.AutoDeploy.AutoDeployAdmin']));
    }
}
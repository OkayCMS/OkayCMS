<?php


namespace Okay\Modules\OkayCMS\AutoDeploy\Controllers;


use Okay\Core\Response;
use Okay\Core\Settings;
use Okay\Modules\OkayCMS\AutoDeploy\Helpers\DeployHelper;

class BuildController
{
    public function build(DeployHelper $deployHelper, Settings $settings, Response $response, $channel, $buildKey)
    {
        
        $currentBuildKey = $settings->get('deploy_build_key');
        if (empty($currentBuildKey)) {
            $settings->set('deploy_last_status_text', "Empty deploy build key. Deploy is stopped!");
            return false;
        } elseif ($buildKey != $currentBuildKey) {
            $settings->set('deploy_last_status_text', "Build key \"{$buildKey}\" is wrong. Deploy is stopped!");
            return false;
        }

        ignore_user_abort(true);
        set_time_limit(0);
        $deployHelper->executeHook($channel);
        
        $response->setContent('OK', RESPONSE_TEXT);
    }
}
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
        if (!$currentBuildKey || !hash_equals((string)$currentBuildKey, (string)$buildKey)) {
            http_response_code(403);
            return false;
        }
        ignore_user_abort(true);
        set_time_limit(0);
        if (!$deployHelper->executeHook($channel)) {
            http_response_code(409);
            $response->setContent('Skipped or failed', RESPONSE_TEXT);
            return false;
        }
        
        $response->setContent('OK', RESPONSE_TEXT);
    }
}
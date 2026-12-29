<?php

use Okay\Core\Modules\Modules;
use Okay\Core\ServiceLocator;
use Okay\Modules\OkayCMS\NovaposhtaCost\Helpers\NPCacheHelper;

if (PHP_SAPI !== 'cli') {
    exit;
}

ini_set('display_errors', false);
error_reporting(false);
set_time_limit(0);

chdir(dirname(__DIR__, 4));

require 'vendor/autoload.php';

$lock = fopen('Okay/log/np_update.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit;
}

try {
    $serviceLocator = ServiceLocator::getInstance();
    $serviceLocator->getService(Modules::class)->startEnabledModules();
    $serviceLocator->getService(NPCacheHelper::class)->updateCache();
} catch (\Throwable $e) {
    echo $e->getMessage() . PHP_EOL;
    exit(1);
}

<?php
use Okay\Core\Modules\Modules;
use Okay\Modules\OkayCMS\AiAssistant\Services\Transition;

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--apply') {
    exit(1);
}
chdir(dirname(__DIR__, 5));
require 'vendor/autoload.php';
$container = require 'Okay/Core/config/container.php';
$container->get(Modules::class)->startEnabledModules();
Transition::upgrade();

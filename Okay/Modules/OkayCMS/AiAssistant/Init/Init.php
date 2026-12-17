<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Init;

use Okay\Core\Modules\AbstractInit;
use Okay\Modules\OkayCMS\AiAssistant\Services\Transition;

class Init extends AbstractInit
{
    public function install()
    {
        $this->setBackendMainController('AiAssistantAdmin');
        Transition::markInstalled();
    }

    public function init()
    {
        // Backend bootstraps disabled modules too.
        $modules = \Okay\Core\ServiceLocator::getInstance()->getService(\Okay\Core\Modules\Modules::class);
        if (!$modules->isActiveModule('OkayCMS', 'AiAssistant')) {
            return;
        }
        foreach (['AiAssistantAdmin'=>'settings', 'AiGenerateAdmin'=>'generate', 'AiTranslateAdmin'=>'translate'] as $controller => $permission) {
            $this->registerBackendController($controller);
            $this->addBackendControllerPermission($controller, 'ai_assistant_'.$permission);
        }
        $this->extendBackendMenu('left_settings', ['ai_assistant_title'=>['AiAssistantAdmin']]);
        $this->addBackendBlock('admin_field_actions', 'field_actions.tpl');
        $this->addBackendBlock('admin_editor_actions', 'editor_actions.tpl');
    }
}

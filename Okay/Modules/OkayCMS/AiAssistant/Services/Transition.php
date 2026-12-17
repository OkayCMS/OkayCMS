<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Services;

use Okay\Core\Database;
use Okay\Core\QueryFactory;
use Okay\Core\ServiceLocator;
use Okay\Core\Settings;
use Okay\Core\Modules\Installer;

final class Transition
{
    /** Run once in maintenance mode, after a database backup and module indexing. */
    public static function upgrade(): void
    {
        $sl = ServiceLocator::getInstance();
        $settings = $sl->getService(Settings::class);
        if ($settings->get('ai_assistant_transition') === 'done') {
            return;
        }
        $db = $sl->getService(Database::class);
        $q = $sl->getService(QueryFactory::class);
        $db->query($q->newSelect()->from('__modules')->cols(['id'])
            ->where('vendor = ?', 'OkayCMS')->where('module_name = ?', 'AiAssistant'));
        if ($id = $db->result('id')) {
            $sl->getService(Installer::class)->update((int)$id);
            self::markInstalled();
        } elseif (trim((string)$settings->get('open_ai_api_key')) !== '') {
            if (!$sl->getService(Installer::class)->install('OkayCMS/AiAssistant')) {
                throw new \RuntimeException('AiAssistant installation failed');
            }
        }
    }

    public static function permissions(string $raw): string
    {
        $list = array_map('trim', explode(',', $raw));
        foreach (['settings'=>'ai_assistant_settings', 'open_ai'=>'ai_assistant_generate'] as $old=>$new) {
            if (in_array($old, $list, true) && !in_array($new, $list, true)) {
                $raw .= ','.$new;
            }
        }
        return $raw;
    }

    public static function markInstalled(): void
    {
        $sl = ServiceLocator::getInstance();
        $settings = $sl->getService(Settings::class);
        if ($settings->get('ai_assistant_transition') === 'done') {
            return;
        }
        $settings->set('ai_assistant_transition', 'pending');
        $db = $sl->getService(Database::class);
        $q = $sl->getService(QueryFactory::class);
        $db->query($q->newSelect()->from('__managers')->cols(['id','permissions'])->where('permissions IS NOT NULL'));
        foreach ($db->results() as $row) {
            $next = self::permissions($row->permissions);
            if ($next !== $row->permissions) {
                $db->query($q->newUpdate()->table('__managers')->cols(['permissions'=>$next])
                    ->where('id = ?', (int)$row->id)->where('permissions = ?', $row->permissions));
                if (!$db->affectedRows()) {
                    throw new \RuntimeException('Concurrent manager update');
                }
            }
        }
        $settings->set('ai_assistant_transition', 'done');
    }
}

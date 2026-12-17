<?php


namespace Okay\Modules\OkayCMS\AutoDeploy\Helpers;


use Okay\Core\Database;
use Okay\Core\EntityFactory;
use Okay\Core\Modules\Extender\ExtenderFacade;
use Okay\Core\Request;
use Okay\Core\ServiceLocator;
use Okay\Core\Settings;
use Okay\Modules\OkayCMS\AutoDeploy\Entities\MigrationsEntity;

class DeployHelper
{
    private $request;
    private $settings;
    private $database;
    private $entityFactory;
    
    private $migrationDir;
    
    public function __construct(Request $request, Settings $settings, Database $database, EntityFactory $entityFactory)
    {
        $this->request = $request;
        $this->settings = $settings;
        $this->database = $database;
        $this->entityFactory = $entityFactory;
        
        $this->migrationDir = dirname(__DIR__) . '/migrations/';
    }

    public function executeHook($channel): bool
    {
        $requestBody = $this->request->post();
        $requestBody = json_decode((string) $requestBody);
        
        $branch = $this->getBranch($channel);

        $currentChannel = $this->settings->get('deploy_build_channel');
        if ($channel != $currentChannel) {
            return false;
        }
        
        // В случае удаления ветки, new будет равен null
        if ($requestBody === null || empty($requestBody->push->changes) || !is_array($requestBody->push->changes)) {
            return false;
        }

        foreach ($requestBody->push->changes as $change) {
            if (isset($change->new->name) && $change->new->name == $branch) {
                return $this->updateProject($branch)['ok'];
            }
        }

        return false;
    }
    
    private function storage(): string
    {
        $root = dirname(__DIR__, 5);
        $base = getenv('OKAY_DEPLOY_DIR') ?: dirname($root) . '/.okay-deploy';
        $dir = $base . '/' . hash('sha256', $root);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException('Check OKAY_DEPLOY_DIR');
        }
        foreach ([$root, $_SERVER['DOCUMENT_ROOT'] ?? ''] as $public) {
            if ($public && realpath($public) && strpos(realpath($dir).'/', realpath($public).'/') === 0) {
                throw new \RuntimeException('Storage must be outside web root');
            }
        }
        return realpath($dir);
    }

    public function locked(callable $action): array
    {
        try {
            $dir = $this->storage();
            $lock = fopen($dir.'/build.lock', 'c');
            if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
                return ['ok' => false, 'status' => 'busy'];
            }
            return $action($dir);
        } catch (\Throwable $e) {
            error_log('AutoDeploy: '.$e->getMessage());
            return ['ok' => false, 'status' => 'failed'];
        } finally {
            if (isset($lock) && is_resource($lock)) {
                fclose($lock);
            }
        }
    }

    public function updateProject($branch, $actor = 'webhook', $confirm = ''): array
    {
        return $this->locked(function ($dir) use ($branch, $actor, $confirm) {
            $id = gmdate('YmdHis').'-'.substr(microtime(), 2, 6).bin2hex(random_bytes(5));
            $file = $dir.'/'.$id.'.log';
            $start = microtime(true);
            if (!in_array($branch, ['dev', 'production'], true)) {
                return ['ok' => false, 'status' => 'failed'];
            }
            $this->settings->set('deploy_last_time', date('d.m.Y H:i:s'));
            $this->settings->set('deploy_status', 'running');
            $status = 'failed';
            try {
                $module = dirname(__DIR__);
                $php = rtrim($this->settings->get('path_to_php') ?: PHP_BINDIR, '/').'/php';
                $host = $_SERVER['HTTP_HOST'] ?? '';
                if (!preg_match('/^[a-z0-9.\[\]:-]+$/iD', $host)) {
                    throw new \RuntimeException('Invalid HTTP host');
                }
                file_put_contents($file, date('c')." | $actor | $branch\n");
                foreach (array_slice(array_reverse(glob($dir.'/*.log')), 8) as $old) {
                    unlink($old);
                }
                $run = static function (array $args) use ($file) {
                    $process = proc_open($args, [
                        0 => ['file', '/dev/null', 'r'],
                        1 => ['file', $file, 'a'],
                        2 => ['redirect', 1],
                    ], $pipes, dirname(__DIR__, 5));
                    return is_resource($process) ? proc_close($process) : -1;
                };
                $code = $run(['bash', $module.'/cli/sync.sh', $branch, $id, $confirm]);
                if ($code === 42) {
                    $status = 'conflict';
                } elseif ($code === 0 && $run([$php, '-v']) === 0 &&
                    $run([$php, $module.'/bin/phing.phar', '-f', $module.'/build.xml',
                        '-Dphp_bin='.$php, '-Dhttp_host='.$host]) === 0) {
                    $status = 'success';
                }
            } finally {
                file_put_contents($file, sprintf("\n%s | %.2fs\n", $status, microtime(true)-$start), FILE_APPEND);
                $this->settings->set('deploy_status', $status);
            }
            return ['ok' => $status === 'success', 'status' => $status, 'id' => $id];
        });
    }

    public function logs($id, $offset): array
    {
        $paths = array_reverse(glob($this->storage().'/*.log'));
        $ids = array_map(static function ($path) { return basename($path, '.log'); }, $paths);
        $index = array_search($id, $ids, true);
        if ($index === false) {
            $index = 0;
            $offset = 0;
        }
        $offset = max(0, (int)$offset);
        $chunk = $paths ? (string)file_get_contents($paths[$index], false, null, $offset, 65536) : '';
        return ['ids' => $ids, 'id' => $ids[$index] ?? '', 'text' => $chunk,
            'offset' => $offset + strlen($chunk), 'more' => strlen($chunk) === 65536,
            'status' => $this->settings->get('deploy_status')];
    }

    public function removeLogs($id): array
    {
        return $this->locked(static function ($dir) use ($id) {
            foreach (glob($dir.'/*.log') as $file) {
                if (($id === '*' || basename($file, '.log') === $id) && !unlink($file)) {
                    return ['ok' => false];
                }
            }
            return ['ok' => true];
        });
    }

    public function executeMigrations()
    {
        /** @var MigrationsEntity $migrationsEntity */
        $migrationsEntity = $this->entityFactory->get(MigrationsEntity::class);
        
        if ($newMigrations = $this->getNewMigrations()) {
            foreach ($newMigrations as $migration) {
                $this->database->restore($migration['full_path']);
                $migrationsEntity->add(['name' => $migration['name']]);
            }
        }
    }
    
    public function getNewMigrations()
    {
        $newMigrations = [];
        /** @var MigrationsEntity $migrationsEntity */
        $migrationsEntity = $this->entityFactory->get(MigrationsEntity::class);

        $migrationsCount = $migrationsEntity->count();
        
        $alreadyExecuted = $migrationsEntity->cols(['name'])->find([
            'limit' => $migrationsCount,
        ]);
        
        foreach (glob($this->migrationDir . "*.up.sql") as $path) {
            $file = pathinfo($path, PATHINFO_BASENAME);
            if (!in_array($file, $alreadyExecuted)) {
                $newMigrations[] = [
                    'full_path' => $path,
                    'name' => $file,
                ];
            }
        }
        return ExtenderFacade::execute(__METHOD__, $newMigrations, func_get_args());
    }
    
    public function createMigration($name)
    {
        $migrationName = date("YmdHis") . (empty($name) ? '' : '_'.$name) . ".up.sql";
        fclose(fopen($this->migrationDir . $migrationName, "w"));
        return ExtenderFacade::execute(__METHOD__, $migrationName, func_get_args());
    }
    
    public function getBranch($channel)
    {
        $branch = null;
        switch ($channel) {
            case 'dev':
                $branch = 'dev';
                break;
            case 'production':
                $branch = 'production';
                break;
        }
        return ExtenderFacade::execute(__METHOD__, $branch, func_get_args());
    }

    public function updateModules() : bool
    {
        $SL = ServiceLocator::getInstance();

        $entityFactory = $SL->getService('Okay\Core\EntityFactory');
        $modulesEntity = $entityFactory->get('Okay\Entities\ModulesEntity');
        $installer = $SL->getService('Okay\Core\Modules\Installer');

        if (!$modules = $modulesEntity->find()) {
            return false;
        }
        foreach ($modules as $module) {
            $installer->update((int)$module->id);
        }

        return true;
    }
}
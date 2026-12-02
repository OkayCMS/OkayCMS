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

    private const CONFLICT_MARKERS = [
        'untracked' => 'The following untracked working tree files would be overwritten',
        'modified'  => 'Your local changes to the following files would be overwritten',
    ];

    private function parseConflicts(): array
    {
        $conflicts = ['untracked' => [], 'modified' => []];

        $log = $this->getLatestLog();
        if ($log === '') {
            return $conflicts;
        }

        $current = null;
        foreach (preg_split('~\r\n|\r|\n~', $log) as $line) {
            foreach (self::CONFLICT_MARKERS as $type => $marker) {
                if (mb_strpos($line, $marker) !== false) {
                    $current = $type;
                    continue 2;
                }
            }

            if ($current === null) {
                continue;
            }

            $file = trim($line);
            if ($file === '' || strpos($file, ' ') !== false || substr($file, -1) === ':') {
                $current = null;
                continue;
            }
            if ($file !== '' && !in_array($file, $conflicts[$current], true)) {
                $conflicts[$current][] = $file;
            }
        }

        return $conflicts;
    }

    public function getConflicts(): array
    {
        $conflicts = $this->parseConflicts();
        $root      = rtrim($this->getProjectRoot(), '/\\');
        $branch    = (string)$this->getBranch($this->settings->get('deploy_build_channel'));

        foreach ($conflicts as $type => $files) {
            $conflicts[$type] = array_values(array_filter($files, function ($file) use ($root, $branch) {
                return $this->isSafePath($file) && is_file($root . '/' . $file) && !$this->isSameAsIncoming($root, $branch, $file);
            }));
        }

        return ExtenderFacade::execute(__METHOD__, $conflicts, func_get_args());
    }

    private function isSameAsIncoming(string $root, string $branch, string $file): bool
    {
        if ($branch === '' || strpos($file, '..') !== false || preg_match('~^([/\\\\]|[a-z]:)~i', $file)) {
            return false;
        }

        $local  = trim($this->runGit($root, 'hash-object -- ' . escapeshellarg($file)));
        $remote = trim($this->runGit($root, 'rev-parse --verify --quiet ' . escapeshellarg('origin/' . $branch . ':' . $file)));

        return preg_match('~^[0-9a-f]{40,64}$~', $local) === 1 && $local === $remote;
    }

    private function clearIdenticalConflicts(string $branch): bool
    {
        $root    = rtrim($this->getProjectRoot(), '/\\');
        $cleared = 0;
        $left    = 0;

        foreach ($this->parseConflicts() as $type => $files) {
            foreach ($files as $file) {
                if (!is_file($root . '/' . $file)) {
                    continue;
                }

                if (!$this->isSameAsIncoming($root, $branch, $file)) {
                    $left++;
                    continue;
                }

                if ($type === 'untracked') {
                    @unlink($root . '/' . $file);
                } else {
                    $this->gitCheckoutFile($root, $file);
                }
                $cleared++;
            }
        }

        return $cleared > 0 && $left === 0;
    }

    private const DIVERGED_MARKERS = [
        'Need to specify how to reconcile divergent branches',
        'have diverged',
    ];

    public function getDivergence(): array
    {
        $result = ['diverged' => false, 'branch' => '', 'local' => [], 'remote' => [], 'same' => 0, 'all_same' => false];

        $log = $this->getLatestLog();
        $found = false;
        foreach (self::DIVERGED_MARKERS as $marker) {
            if (mb_strpos($log, $marker) !== false) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            return ExtenderFacade::execute(__METHOD__, $result, func_get_args());
        }

        $branch = (string)$this->getBranch($this->settings->get('deploy_build_channel'));
        if ($branch === '') {
            return ExtenderFacade::execute(__METHOD__, $result, func_get_args());
        }

        $result['diverged'] = true;
        $result['branch']   = $branch;
        $result['local']    = $this->gitLogRange('origin/' . $branch . '..HEAD');
        $result['remote']   = $this->gitLogRange('HEAD..origin/' . $branch);

        $remoteSubjects = array_column($result['remote'], 'subject');
        foreach ($result['local'] as $commit) {
            if (in_array($commit['subject'], $remoteSubjects, true)) {
                $result['same']++;
            }
        }
        $result['all_same'] = $result['local'] && $result['same'] === count($result['local']);

        return ExtenderFacade::execute(__METHOD__, $result, func_get_args());
    }

    public function takeRepositoryVersion(bool $keepCopies = false): array
    {
        $result = ['ok' => false, 'backup_branch' => '', 'backup_dir' => '', 'error' => ''];

        $branch = (string)$this->getBranch($this->settings->get('deploy_build_channel'));
        if ($branch === '') {
            $result['error'] = 'no_branch';
            return $result;
        }

        $root       = rtrim($this->getProjectRoot(), '/\\');
        $divergence = $this->getDivergence();
        $conflicts  = $this->getConflicts();

        if ($keepCopies) {
            $stamp     = date('Y-m-d_H-i-s');
            $backupDir = dirname(__DIR__) . '/tmp/conflicts_' . $stamp;
            $files     = array_merge($conflicts['untracked'], $conflicts['modified']);

            foreach ($files as $file) {
                if (!$this->copyToBackup($root . '/' . $file, $backupDir . '/' . $file)) {
                    $result['error'] = 'не удалось сохранить копию: ' . $file;
                    return $result;
                }
            }
            if ($files) {
                $result['backup_dir'] = 'Okay/Modules/OkayCMS/AutoDeploy/tmp/conflicts_' . $stamp;
            }

            if (!empty($divergence['local'])) {
                $backup = 'autodeploy-backup-' . $stamp;
                $this->runGit($root, 'branch ' . escapeshellarg($backup));
                $result['backup_branch'] = $backup;
            }
        }

        $this->runGit($root, 'fetch origin ' . escapeshellarg($branch));
        $this->runGit($root, 'reset --hard ' . escapeshellarg('origin/' . $branch));
        $result['ok'] = true;

        if ($result['backup_branch'] || $result['backup_dir']) {
            $this->pushLog(implode(PHP_EOL, array_filter([
                date("d.m.Y H:i:s") . ' (копии)',
                $result['backup_branch'] ? 'Ветка с коммитами сервера: ' . $result['backup_branch'] : '',
                $result['backup_dir'] ? 'Копии файлов: ' . $result['backup_dir'] : '',
            ])));
        }

        return ExtenderFacade::execute(__METHOD__, $result, func_get_args());
    }

    private function gitLogRange(string $range): array
    {
        $output = $this->runGit(
            rtrim($this->getProjectRoot(), '/\\'),
            'log --oneline --no-decorate ' . escapeshellarg($range)
        );

        $commits = [];
        foreach (preg_split('~\r\n|\r|\n~', $output) as $line) {
            $line = trim($line);
            if ($line !== '') {
                list($hash, $subject) = array_pad(explode(' ', $line, 2), 2, '');
                $commits[] = ['hash' => $hash, 'subject' => $subject];
            }
        }

        return $commits;
    }

    private function runGit(string $root, string $args): string
    {
        $output = [];
        @exec('cd ' . escapeshellarg($root) . ' && git ' . $args . ' 2>&1', $output);

        return implode(PHP_EOL, $output);
    }

    private function getProjectRoot(): string
    {
        return dirname(__DIR__, 5);
    }

    private function isSafePath(string $file): bool
    {
        return $file !== '' && strpos($file, '..') === false && !preg_match('~^([/\\\\]|[a-z]:)~i', $file);
    }

    private function copyToBackup(string $source, string $target): bool
    {
        if (!is_file($source)) {
            return false;
        }

        $dir = dirname($target);
        if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
            return false;
        }

        return @copy($source, $target);
    }

    private function gitCheckoutFile(string $root, string $file): void
    {
        $command = 'cd ' . escapeshellarg($root) . ' && git checkout -- ' . escapeshellarg($file) . ' 2>&1';
        @exec($command);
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
                $this->updateProject($branch);
                return true;
            }
        }

        return false;
    }
    
    public function updateProject($branch, $retried = false)
    {
        $pathToPhp = $this->settings->get('path_to_php')
            ?: (defined('PHP_BINDIR') && PHP_BINDIR
                ? rtrim(PHP_BINDIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : '');
        $dir = dirname(__DIR__);

        $now   = date("d.m.Y H:i:s");
        $entry = $now;
        $this->pushLog($entry);

        $this->settings->set('deploy_last_time', $now);

        $process = popen("{$pathToPhp}php {$dir}/bin/phing.phar -f {$dir}/build.xml -Dbranch=\"{$branch}\" -Dphp_path=\"{$pathToPhp}\" -Dhttp_host={$_SERVER['HTTP_HOST']} 2>&1", 'r');
        while ($process && ($line = fgets($process)) !== false) {
            $entry .= PHP_EOL . rtrim($line);
            $this->replaceLatestLog($entry);
        }
        if ($process) {
            pclose($process);
        }

        if ($entry === $now) {
            $this->replaceLatestLog($entry . PHP_EOL . '(сборка не вернула вывода)');
        }

        if (!$retried && $this->clearIdenticalConflicts((string)$branch)) {
            $this->updateProject($branch, true);
        }
    }

    private const HISTORY_LIMIT = 8;

    private const HISTORY_SEPARATOR = "\n\n==================== deploy ====================\n\n";

    private function pushLog(string $entry): void
    {
        $previous = (string)$this->settings->get('deploy_last_status_text');
        $entries = $previous === '' ? [] : explode(self::HISTORY_SEPARATOR, $previous);
        array_unshift($entries, $entry);
        $entries = array_slice($entries, 0, self::HISTORY_LIMIT);
        $this->settings->set('deploy_last_status_text', implode(self::HISTORY_SEPARATOR, $entries));
    }

    private function replaceLatestLog(string $entry): void
    {
        $entries = explode(self::HISTORY_SEPARATOR, (string)$this->settings->get('deploy_last_status_text'));
        $entries[0] = $entry;
        $this->settings->set('deploy_last_status_text', implode(self::HISTORY_SEPARATOR, $entries));
    }

    public function getLogEntries(): array
    {
        $log = (string)$this->settings->get('deploy_last_status_text');
        $entries = [];
        foreach ($log === '' ? [] : explode(self::HISTORY_SEPARATOR, $log) as $text) {
            $entries[] = ['id' => trim(strtok($text, "\n")), 'text' => $text];
        }

        return $entries;
    }

    public function closeLogEntry(string $id): void
    {
        $kept = [];
        foreach ($this->getLogEntries() as $entry) {
            if ($entry['id'] !== $id) {
                $kept[] = $entry['text'];
            }
        }
        $this->settings->set('deploy_last_status_text', implode(self::HISTORY_SEPARATOR, $kept));
    }

    private function getLatestLog(): string
    {
        $log = (string)$this->settings->get('deploy_last_status_text');
        $parts = explode(self::HISTORY_SEPARATOR, $log);

        return $parts[0];
    }

    public function getLastDeployTime(): string
    {
        $log = $this->getLatestLog();
        if ($log === '') {
            return '';
        }
        $firstLine = trim(strtok($log, "\n"));

        return preg_match('~^\d{2}\.\d{2}\.\d{4} \d{2}:\d{2}:\d{2}~', $firstLine) ? $firstLine : '';
    }

    /**
     * Метод выполняет все новые миграции
     * @throws \Exception
     */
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
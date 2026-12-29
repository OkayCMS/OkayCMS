<?php


namespace Okay\Modules\OkayCMS\NovaposhtaCost\Helpers;


use Okay\Core\Settings;

class NPBackgroundLauncher
{
    const SETTING = 'np_launcher';
    const PATH_SETTING = 'np_php_path';
    const METHODS = ['exec', 'shell_exec', 'proc_open', 'popen', 'system', 'passthru'];

    private Settings $settings;

    public function __construct(Settings $settings)
    {
        $this->settings = $settings;
    }

    public static function normalizePath($path): string
    {
        return mb_substr(trim((string) preg_replace('~[\x00-\x1F\x7F]~', '', (string) $path)), 0, 255);
    }

    public function savePath($path): void
    {
        $path = self::normalizePath($path);
        if ($path !== $this->getCustomPath()) {
            $this->settings->set(self::SETTING, '');
        }
        $this->settings->set(self::PATH_SETTING, $path);
    }

    public function getCustomPath(): string
    {
        return self::normalizePath($this->settings->get(self::PATH_SETTING));
    }

    public function getDetectedPhp(): string
    {
        return $this->getPhpPaths()[0];
    }

    public function getAutoPhp(): string
    {
        $launcher = $this->getCustomPath() === '' ? $this->getStoredLauncher() : null;
        if ($launcher) {
            return $this->buildPhp($launcher['php'], $launcher['ini']);
        }
        return $this->buildPhp($this->getDetectedPhp(), PHP_SAPI === 'cli');
    }

    public function getRunScript(): string
    {
        return $this->quoteArg(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'run.php');
    }

    public function getRunCommand(): string
    {
        $custom = $this->getCustomPath();
        $php = $custom !== '' ? $this->buildPhp($custom, false) : $this->getAutoPhp();
        return $php . ' ' . $this->getRunScript();
    }

    private function getStoredLauncher(): ?array
    {
        $launcher = json_decode((string) $this->settings->get(self::SETTING), true);
        if (empty($launcher['method']) || empty($launcher['php']) || !isset($launcher['ini'])) {
            return null;
        }
        $custom = $this->getCustomPath();
        if ($custom !== '' && $launcher['php'] !== $custom) {
            return null;
        }
        return $launcher;
    }

    public function getCronCommand(string $time, int $days): string
    {
        list($hours, $minutes) = explode(':', NPCacheHelper::normalizeAutoUpdateTime($time));
        $days = min(NPCacheHelper::normalizeAutoUpdateDays($days), 31);
        return (int) $minutes . ' ' . (int) $hours . ' ' . ($days > 1 ? '*/' . $days : '*') . ' * * ' . $this->getRunCommand();
    }

    public function launch(): bool
    {
        $launcher = $this->getStoredLauncher();
        if (!$launcher || !function_exists($launcher['method'])) {
            $launcher = $this->detect();
            $this->settings->set(self::SETTING, $launcher ? json_encode($launcher) : '');
        }
        if (empty($launcher)) {
            return false;
        }

        $command = $this->buildCommand($launcher['php'], $launcher['ini']);
        if (DIRECTORY_SEPARATOR === '\\') {
            pclose(popen('start "" /B ' . $command . ' > NUL 2>&1', 'r'));
        } else {
            $this->execute($launcher['method'], $command . ' > /dev/null 2>&1 &');
        }
        return true;
    }

    private function detect(): ?array
    {
        $custom = $this->getCustomPath();
        $minVersionId = PHP_MAJOR_VERSION * 10000 + PHP_MINOR_VERSION * 100;
        $check = $custom !== '' ? 'true' : "extension_loaded('pdo_mysql') && PHP_VERSION_ID >= {$minVersionId}";
        $probe = ' -r ' . escapeshellarg("echo ({$check}) ? 'np_launcher_ok' : '';") . ' 2>&1';
        $iniVariants = PHP_SAPI === 'cli' ? [true, false] : [false, true];
        if ($custom !== '') {
            $iniVariants = [false];
        }
        foreach (self::METHODS as $method) {
            if (!function_exists($method)) {
                continue;
            }
            foreach ($custom !== '' ? [$custom] : $this->getPhpPaths() as $php) {
                foreach ($iniVariants as $ini) {
                    if (strpos((string) $this->execute($method, $this->buildPhp($php, $ini) . $probe), 'np_launcher_ok') !== false) {
                        return ['method' => $method, 'php' => $php, 'ini' => $ini];
                    }
                }
            }
        }
        return null;
    }

    private function getPhpPaths(): array
    {
        $exe = DIRECTORY_SEPARATOR === '\\' ? '.exe' : '';
        $paths = [];
        if (PHP_SAPI === 'cli') {
            $paths[] = PHP_BINARY;
        }
        if ($exe === '') {
            $version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
            $short = PHP_MAJOR_VERSION . PHP_MINOR_VERSION;
            foreach (array_unique([dirname(PHP_BINARY), PHP_BINDIR, '/usr/bin', '/usr/local/bin']) as $dir) {
                $paths[] = $dir . '/php' . $version;
            }
            $paths[] = '/opt/remi/php' . $short . '/root/usr/bin/php';
            $paths[] = '/usr/local/php' . $short . '/bin/php';
            $paths[] = '/opt/php' . $short . '/bin/php';
        }
        $paths[] = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'php' . $exe;
        $paths[] = dirname(PHP_BINARY, 2) . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'php' . $exe;
        $paths[] = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php' . $exe;

        $blind = ini_get('open_basedir') !== '' && $exe === '';
        $guess = PHP_BINDIR . '/php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        $paths = array_values(array_filter(array_unique($paths), function ($path) use ($blind, $guess) {
            return @is_file($path) || ($blind && $path === $guess);
        }));
        $paths[] = 'php';
        return $paths;
    }

    private function buildPhp(string $php, bool $withIni): string
    {
        $command = $this->quoteArg($php);
        if ($withIni && ($ini = php_ini_loaded_file())) {
            $command .= ' -c ' . $this->quoteArg($ini);
        }
        return $command;
    }

    private function quoteArg(string $arg): string
    {
        $safe = DIRECTORY_SEPARATOR === '\\' ? '~^[\w@+=:,./\\\\-]+$~' : '~^[\w@%+=:,./-]+$~';
        return preg_match($safe, $arg) ? $arg : escapeshellarg($arg);
    }

    private function buildCommand(string $php, bool $withIni): string
    {
        return $this->buildPhp($php, $withIni) . ' ' . $this->getRunScript();
    }

    private function execute(string $method, string $command): ?string
    {
        switch ($method) {
            case 'exec':
                exec($command, $output);
                return implode("\n", $output);
            case 'shell_exec':
                return shell_exec($command) ?: null;
            case 'proc_open':
                $process = proc_open($command, [1 => ['pipe', 'w']], $pipes);
                if (!is_resource($process)) {
                    return null;
                }
                $output = stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                proc_close($process);
                return $output;
            case 'popen':
                $handle = popen($command, 'r');
                if (!$handle) {
                    return null;
                }
                $output = stream_get_contents($handle);
                pclose($handle);
                return $output;
            case 'system':
            case 'passthru':
                ob_start();
                $method($command);
                return ob_get_clean();
        }
        return null;
    }
}

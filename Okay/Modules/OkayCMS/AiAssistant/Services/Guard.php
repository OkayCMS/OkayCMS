<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Services;

final class Guard
{
    private $lock;

    public function acquire(int $manager, array $request): void
    {
        $path = sys_get_temp_dir().'/okay-ai-'.hash('sha256', __DIR__);
        if ((!is_dir($path) && !@mkdir($path,0700) && !is_dir($path)) || is_link($path)) {
            throw new \RuntimeException('busy');
        }
        $key = json_encode([$manager, $request['entity'], $request['entityId'] ?: $request['draft'],
            $request['contentLanguageId'], $request['field']], JSON_THROW_ON_ERROR);
        // Bound the number of lock files, including for unsaved drafts.
        $this->lock = fopen($path.'/'.substr(hash('sha256',$key),0,4), 'c');
        if (!$this->lock || !flock($this->lock, LOCK_EX | LOCK_NB)) {
            throw new \RuntimeException('busy');
        }
        $file = fopen($path.'/rates', 'c+');
        if (!$file || !flock($file, LOCK_EX)) {
            throw new \RuntimeException('busy');
        }
        try {
            $now = time();
            $hits = array_filter(json_decode(stream_get_contents($file),true) ?: [],
                static function ($hit) use ($now) { return $hit[0] > $now-600; });
            $minute = array_filter($hits, static function ($hit) use ($now) { return $hit[0] > $now-60; });
            if (in_array($request['requestId'], array_column($hits, 2), true) ||
                count($minute) >= 60 || count(array_keys(array_column($minute,1),$manager,true)) >= 12) {
                throw new \RuntimeException('busy');
            }
            $hits[] = [$now,$manager,$request['requestId']];
            rewind($file);
            ftruncate($file,0);
            fwrite($file,json_encode(array_values($hits)));
        } finally {
            fclose($file);
        }
    }

    public function __destruct()
    {
        if (is_resource($this->lock)) {
            fclose($this->lock);
        }
    }
}

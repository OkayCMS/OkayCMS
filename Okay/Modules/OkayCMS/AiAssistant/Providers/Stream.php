<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Providers;

use RuntimeException;

final class Stream
{
    private $pending = '';
    private $chat;
    private $stop = false;
    private $done = false;
    private $emit;

    public function __construct(bool $chat, callable $emit)
    {
        $this->chat = $chat;
        $this->emit = $emit;
    }

    public function push(string $bytes): void
    {
        $this->pending .= $bytes;
        while (preg_match('/\r?\n\r?\n/', $this->pending, $match, PREG_OFFSET_CAPTURE)) {
            [$delimiter, $pos] = $match[0];
            $frame = substr($this->pending, 0, $pos);
            $this->pending = substr($this->pending, $pos + strlen($delimiter));
            preg_match_all('/^data: ?(.*)$/m', $frame, $lines);
            if (!$lines[1]) {
                continue;
            }
            $data = trim(implode("\n", $lines[1]));
            if ($this->chat && $data === '[DONE]') {
                $this->done = $this->stop;
                continue;
            }
            $event = json_decode($data, true);
            $type = $event['type'] ?? '';
            if (!is_array($event) || isset($event['error']) ||
                in_array($type, ['error','response.failed','response.incomplete','response.refusal.delta'], true)) {
                throw new RuntimeException('incomplete');
            }
            $delta = '';
            if ($this->chat) {
                $choice = $event['choices'][0] ?? [];
                $delta = $choice['delta']['content'] ?? '';
                if (isset($choice['finish_reason'])) {
                    $this->stop = $choice['finish_reason'] === 'stop';
                }
            } elseif ($type === 'response.completed') {
                $this->done = ($event['response']['status'] ?? 'completed') === 'completed';
            } elseif ($type === 'response.output_text.delta') {
                $delta = $event['delta'] ?? '';
            }
            if ($delta !== '') {
                ($this->emit)($delta);
            }
        }
        if (strlen($this->pending) > 2097152) {
            throw new RuntimeException('limit');
        }
    }

    public function finish(): void
    {
        if (!$this->done || trim($this->pending) !== '') {
            throw new RuntimeException('incomplete');
        }
    }
}

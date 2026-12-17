<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Providers;

use RuntimeException;

final class OpenAiProvider implements ProviderInterface
{
    private $key;

    public function __construct(string $key)
    {
        if (!preg_match('/^[!-~]{1,1024}$/D', $key)) {
            throw new RuntimeException('key');
        }
        $this->key = $key;
    }

    public function models(): array
    {
        $raw = $this->request('models');
        $data = json_decode($raw, true);
        if (!is_array($data['data'] ?? null)) {
            throw new RuntimeException('network');
        }
        $ids = array_filter(array_column($data['data'], 'id'), static function ($id) {
            return preg_match('/^(?:gpt-|chatgpt-|o[134](?:-|$)|ft:)/', $id)
                && !preg_match('/image|audio|realtime|moderation|embedding|transcribe|tts|live-|cyber/i', $id);
        });
        sort($ids);
        return array_values(array_unique($ids));
    }

    public function stream(array $payload, callable $emit): void
    {
        $chat = isset($payload['messages']);
        $stream = new Stream($chat, $emit);
        $this->request($chat ? 'chat/completions' : 'responses', $payload, $stream);
        $stream->finish();
    }

    private function request(string $route, array $body = [], ?Stream $stream = null): string
    {
        $ch = curl_init('https://api.openai.com/v1/'.$route);
        $raw = '';
        $failure = null;
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => $stream ? 100 : 20,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$this->key, 'Content-Type: application/json'],
            CURLOPT_WRITEFUNCTION => static function ($handle, $chunk) use ($stream, &$raw, &$failure) {
                if (connection_aborted()) {
                    return 0;
                }
                if ($stream && curl_getinfo($handle, CURLINFO_HTTP_CODE) === 200) {
                    try {
                        $stream->push($chunk);
                    } catch (\Throwable $e) {
                        $failure = $e;
                        return 0;
                    }
                } else {
                    $raw .= $chunk;
                    if (strlen($raw) > 4194304) {
                        return 0;
                    }
                }
                return strlen($chunk);
            },
        ]);
        if ($body) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
        }
        $ok = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        unset($ch);
        if ($failure) {
            throw $failure;
        }
        if (!$ok || $status !== 200) {
            $code = json_decode($raw, true)['error']['code'] ?? '';
            $errors = ['insufficient_quota'=>'quota','context_length_exceeded'=>'limit','model_not_found'=>'model'];
            $byStatus = [400=>'invalid',401=>'key',403=>'denied',404=>'model',429=>'busy'];
            throw new RuntimeException($errors[$code] ?? $byStatus[$status] ?? ($errno === 28 ? 'timeout' : 'network'));
        }
        return $raw;
    }
}

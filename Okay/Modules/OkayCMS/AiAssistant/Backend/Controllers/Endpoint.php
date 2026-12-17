<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Backend\Controllers;

use Okay\Admin\Controllers\IndexAdmin;
use RuntimeException;

abstract class Endpoint extends IndexAdmin
{
    protected function authorize(string $permission): void
    {
        if (!$this->request->method('POST') || !session_id() || !is_string($_POST['session_id'] ?? null)
            || !hash_equals(session_id(), $_POST['session_id'])
            || !in_array('ai_assistant_'.$permission, (array)$this->manager->permissions, true)
            || !$this->languages->getLangId() || (int)($_POST['contentLanguageId'] ?? 0) !== (int)$this->languages->getLangId()) {
            throw new RuntimeException('denied');
        }
    }

    protected function failure(\Throwable $error): string
    {
        $code = $error->getMessage();
        return in_array($code, ['invalid','key','denied','busy','incomplete','model','limit','quota','timeout','empty','network'], true)
            ? $code : 'invalid';
    }

    protected function reply(array $data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}

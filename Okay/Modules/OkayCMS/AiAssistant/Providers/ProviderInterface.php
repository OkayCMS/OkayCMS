<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Providers;

interface ProviderInterface
{
    public function models(): array;
    public function stream(array $payload, callable $emit): void;
}

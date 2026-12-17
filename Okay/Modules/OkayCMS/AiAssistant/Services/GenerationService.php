<?php
namespace Okay\Modules\OkayCMS\AiAssistant\Services;

use Okay\Modules\OkayCMS\AiAssistant\Providers\ProviderInterface;

final class GenerationService
{
    public function run(ProviderInterface $provider, array $request, array $values, string $language, string $from, callable $send): void
    {
        $prompt = new PromptBuilder();
        [$instructions, $input] = $prompt->build($request, $values, $language, $from);
        $body = ModelCatalog::payload($values['open_ai_model'], $instructions, $input, $values);
        $output = '';
        $provider->stream($body, static function ($delta) use (&$output, $send) {
            $output .= $delta;
            if (strlen($output) > 262144 || connection_aborted()) {
                throw new \RuntimeException('incomplete');
            }
            $send('delta', $delta);
        });
        $send('done', $prompt->finish($output, $request['field']));
    }
}

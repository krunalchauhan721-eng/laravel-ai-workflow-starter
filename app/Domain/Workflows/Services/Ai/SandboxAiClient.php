<?php

namespace App\Domain\Workflows\Services\Ai;

use App\Domain\Workflows\Contracts\AiProviderClient;
use App\Domain\Workflows\DTOs\AiCompletionRequest;
use App\Domain\Workflows\DTOs\AiCompletionResponse;

/**
 * Deterministic local/CI AI provider used when external LLM API keys are not configured.
 */
final class SandboxAiClient implements AiProviderClient
{
    public function complete(AiCompletionRequest $request): AiCompletionResponse
    {
        $startedAt = hrtime(true);
        $encodedInput = json_encode($request->inputPayload, JSON_UNESCAPED_SLASHES) ?: '{}';
        $lowered = strtolower($encodedInput);

        $priority = match (true) {
            str_contains($lowered, 'outage'), str_contains($lowered, 'urgent'), str_contains($lowered, 'critical') => 'high',
            str_contains($lowered, 'billing'), str_contains($lowered, 'invoice') => 'medium',
            default => 'normal',
        };

        $structuredOutput = [
            'mode' => 'sandbox',
            'summary' => 'Processed workflow payload using deterministic sandbox evaluation.',
            'priority' => $priority,
            'recommended_action' => $priority === 'high' ? 'escalate_to_oncall' : 'route_standard_queue',
            'confidence' => 0.92,
        ];

        $elapsedMs = max(1, (int) round((hrtime(true) - $startedAt) / 1_000_000));
        $inputTokens = max(12, (int) ceil(strlen($request->systemPrompt.$encodedInput) / 4));
        $outputTokens = max(18, (int) ceil(strlen(json_encode($structuredOutput) ?: '') / 4));

        return new AiCompletionResponse(
            structuredOutput: $structuredOutput,
            inputTokens: $inputTokens,
            outputTokens: $outputTokens,
            latencyMs: $elapsedMs,
        );
    }
}

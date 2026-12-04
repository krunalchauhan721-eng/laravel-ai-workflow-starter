<?php

namespace App\Domain\Workflows\Services\Ai;

use App\Domain\Workflows\Contracts\AiProviderClient;
use App\Domain\Workflows\DTOs\AiCompletionRequest;
use App\Domain\Workflows\DTOs\AiCompletionResponse;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class OpenAiClient implements AiProviderClient
{
    public function complete(AiCompletionRequest $request): AiCompletionResponse
    {
        $apiKey = (string) config('ai.providers.openai.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('OPENAI_API_KEY is not configured.');
        }

        $startedAt = hrtime(true);
        $baseUrl = rtrim((string) config('ai.providers.openai.base_url'), '/');

        $response = Http::withToken($apiKey)
            ->timeout($request->timeoutSeconds)
            ->retry(2, 250)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $request->model ?: config('ai.providers.openai.model'),
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $request->systemPrompt.' Respond strictly with valid JSON.'],
                    ['role' => 'user', 'content' => json_encode($request->inputPayload, JSON_THROW_ON_ERROR)],
                ],
            ])
            ->throw()
            ->json();

        $content = (string) data_get($response, 'choices.0.message.content', '{}');
        $decoded = json_decode($content, true);

        return new AiCompletionResponse(
            structuredOutput: is_array($decoded) ? $decoded : ['raw_text' => $content],
            inputTokens: (int) data_get($response, 'usage.prompt_tokens', 0),
            outputTokens: (int) data_get($response, 'usage.completion_tokens', 0),
            latencyMs: max(1, (int) round((hrtime(true) - $startedAt) / 1_000_000)),
        );
    }
}

<?php

namespace App\Domain\Workflows\Services\Ai;

use App\Domain\Workflows\Contracts\AiProviderClient;
use App\Domain\Workflows\DTOs\AiCompletionRequest;
use App\Domain\Workflows\DTOs\AiCompletionResponse;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class GeminiClient implements AiProviderClient
{
    public function complete(AiCompletionRequest $request): AiCompletionResponse
    {
        $apiKey = (string) config('ai.providers.gemini.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY is not configured.');
        }

        $startedAt = hrtime(true);
        $baseUrl = rtrim((string) config('ai.providers.gemini.base_url'), '/');
        $model = $request->model ?: config('ai.providers.gemini.model');

        $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
            ->timeout($request->timeoutSeconds)
            ->retry(2, 250)
            ->post("{$baseUrl}/models/{$model}:generateContent", [
                'systemInstruction' => [
                    'parts' => [['text' => $request->systemPrompt]],
                ],
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => json_encode($request->inputPayload, JSON_THROW_ON_ERROR)]],
                ]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ],
            ])
            ->throw()
            ->json();

        $content = (string) data_get($response, 'candidates.0.content.parts.0.text', '{}');
        $decoded = json_decode($content, true);

        return new AiCompletionResponse(
            structuredOutput: is_array($decoded) ? $decoded : ['raw_text' => $content],
            inputTokens: (int) data_get($response, 'usageMetadata.promptTokenCount', 0),
            outputTokens: (int) data_get($response, 'usageMetadata.candidatesTokenCount', 0),
            latencyMs: max(1, (int) round((hrtime(true) - $startedAt) / 1_000_000)),
        );
    }
}

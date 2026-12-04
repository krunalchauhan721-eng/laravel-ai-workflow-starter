<?php

namespace App\Domain\Workflows\Services\Ai;

use App\Domain\Workflows\Contracts\AiProviderClient;
use App\Domain\Workflows\Enums\AiProvider;

final class AiProviderFactory
{
    public function make(AiProvider $provider): AiProviderClient
    {
        return match ($provider) {
            AiProvider::OpenAI => app(OpenAiClient::class),
            AiProvider::Gemini => app(GeminiClient::class),
            AiProvider::Sandbox => app(SandboxAiClient::class),
        };
    }
}

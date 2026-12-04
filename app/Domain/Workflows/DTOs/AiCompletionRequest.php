<?php

namespace App\Domain\Workflows\DTOs;

use App\Domain\Workflows\Enums\AiProvider;

final readonly class AiCompletionRequest
{
    /**
     * @param  array<string, mixed>  $inputPayload
     */
    public function __construct(
        public AiProvider $provider,
        public string $model,
        public string $systemPrompt,
        public array $inputPayload,
        public int $timeoutSeconds = 20,
    ) {}
}

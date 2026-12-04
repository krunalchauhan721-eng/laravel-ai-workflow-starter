<?php

namespace App\Domain\Workflows\DTOs;

final readonly class AiCompletionResponse
{
    /**
     * @param  array<string, mixed>  $structuredOutput
     */
    public function __construct(
        public array $structuredOutput,
        public int $inputTokens,
        public int $outputTokens,
        public int $latencyMs,
    ) {}
}

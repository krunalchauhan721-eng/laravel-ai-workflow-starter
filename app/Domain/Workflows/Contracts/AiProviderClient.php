<?php

namespace App\Domain\Workflows\Contracts;

use App\Domain\Workflows\DTOs\AiCompletionRequest;
use App\Domain\Workflows\DTOs\AiCompletionResponse;

interface AiProviderClient
{
    public function complete(AiCompletionRequest $request): AiCompletionResponse;
}

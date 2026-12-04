<?php

namespace App\Domain\Workflows\DTOs;

use App\Http\Requests\TriggerWorkflowRequest;
use Illuminate\Http\Request;

final readonly class TriggerWorkflowData
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $idempotencyKey,
        public string $triggerSource,
        public array $payload,
    ) {}

    public static function fromApiRequest(TriggerWorkflowRequest $request): self
    {
        $payload = $request->validated('payload', []);
        $key = $request->header('X-Idempotency-Key')
            ?? $request->validated('idempotency_key')
            ?? hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        return new self(
            idempotencyKey: (string) $key,
            triggerSource: 'api',
            payload: is_array($payload) ? $payload : [],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromWebhook(Request $request, array $payload): self
    {
        $key = $request->header('X-Idempotency-Key')
            ?? hash('sha256', $request->getContent());

        return new self(
            idempotencyKey: (string) $key,
            triggerSource: 'webhook',
            payload: $payload,
        );
    }
}

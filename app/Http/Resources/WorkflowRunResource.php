<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domain\Workflows\Models\WorkflowRun
 */
final class WorkflowRunResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workflow_id' => $this->workflow_id,
            'idempotency_key' => $this->idempotency_key,
            'trigger_source' => $this->trigger_source,
            'status' => $this->status->value,
            'provider' => $this->provider->value,
            'model' => $this->model,
            'input_payload' => $this->input_payload,
            'output_payload' => $this->output_payload,
            'telemetry' => [
                'input_tokens' => $this->input_tokens,
                'output_tokens' => $this->output_tokens,
                'latency_ms' => $this->latency_ms,
            ],
            'error_message' => $this->error_message,
            'approved_by_id' => $this->approved_by_id,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

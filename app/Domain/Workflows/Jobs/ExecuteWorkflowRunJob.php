<?php

namespace App\Domain\Workflows\Jobs;

use App\Domain\Workflows\DTOs\AiCompletionRequest;
use App\Domain\Workflows\Enums\RunStatus;
use App\Domain\Workflows\Models\WorkflowRun;
use App\Domain\Workflows\Services\Ai\AiProviderFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class ExecuteWorkflowRunJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 90];

    public function __construct(
        public readonly int $workflowRunId,
    ) {}

    public function handle(AiProviderFactory $providerFactory): void
    {
        $run = WorkflowRun::query()
            ->with('workflow')
            ->find($this->workflowRunId);

        if ($run === null || $run->workflow === null) {
            return;
        }

        if (in_array($run->status, [RunStatus::Completed, RunStatus::AwaitingApproval], true)) {
            return;
        }

        $run->forceFill(['status' => RunStatus::Running])->save();

        $client = $providerFactory->make($run->provider);
        $completion = $client->complete(new AiCompletionRequest(
            provider: $run->provider,
            model: $run->model,
            systemPrompt: $run->workflow->system_prompt,
            inputPayload: $run->input_payload,
            timeoutSeconds: (int) config('ai.http_timeout', 20),
        ));

        $terminalStatus = $run->workflow->requires_approval
            ? RunStatus::AwaitingApproval
            : RunStatus::Completed;

        $run->forceFill([
            'status' => $terminalStatus,
            'output_payload' => $completion->structuredOutput,
            'input_tokens' => $completion->inputTokens,
            'output_tokens' => $completion->outputTokens,
            'latency_ms' => $completion->latencyMs,
            'error_message' => null,
            'completed_at' => $terminalStatus === RunStatus::Completed ? now() : null,
        ])->save();
    }

    public function failed(Throwable $exception): void
    {
        WorkflowRun::query()
            ->whereKey($this->workflowRunId)
            ->update([
                'status' => RunStatus::Failed->value,
                'error_message' => $exception->getMessage(),
                'updated_at' => now(),
            ]);
    }
}

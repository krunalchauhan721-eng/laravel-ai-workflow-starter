<?php

namespace App\Domain\Workflows\Actions;

use App\Domain\Workflows\DTOs\TriggerWorkflowData;
use App\Domain\Workflows\Enums\RunStatus;
use App\Domain\Workflows\Jobs\ExecuteWorkflowRunJob;
use App\Domain\Workflows\Models\Workflow;
use App\Domain\Workflows\Models\WorkflowRun;
use Illuminate\Support\Facades\DB;

final class TriggerWorkflowRunAction
{
    /**
     * Enqueues a workflow run idempotently using (workflow_id, idempotency_key).
     */
    public function execute(Workflow $workflow, TriggerWorkflowData $data): WorkflowRun
    {
        return DB::transaction(function () use ($workflow, $data): WorkflowRun {
            $existing = WorkflowRun::query()
                ->where('workflow_id', $workflow->getKey())
                ->where('idempotency_key', $data->idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $run = WorkflowRun::query()->create([
                'tenant_id' => $workflow->tenant_id,
                'workflow_id' => $workflow->getKey(),
                'idempotency_key' => $data->idempotencyKey,
                'trigger_source' => $data->triggerSource,
                'status' => RunStatus::Queued,
                'provider' => $workflow->provider,
                'model' => $workflow->model,
                'input_payload' => $data->payload,
            ]);

            DB::afterCommit(static function () use ($run): void {
                ExecuteWorkflowRunJob::dispatch((int) $run->getKey());
            });

            return $run;
        });
    }
}

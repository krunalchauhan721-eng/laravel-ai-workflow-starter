<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Workflows\Actions\TriggerWorkflowRunAction;
use App\Domain\Workflows\DTOs\TriggerWorkflowData;
use App\Domain\Workflows\Models\Workflow;
use App\Http\Controllers\Controller;
use App\Http\Requests\TriggerWorkflowRequest;
use App\Http\Resources\WorkflowRunResource;
use Illuminate\Http\JsonResponse;

final class TriggerWorkflowController extends Controller
{
    public function __invoke(
        TriggerWorkflowRequest $request,
        Workflow $workflow,
        TriggerWorkflowRunAction $triggerRun,
    ): JsonResponse {
        $this->authorize('trigger', $workflow);

        $run = $triggerRun->execute(
            workflow: $workflow,
            data: TriggerWorkflowData::fromApiRequest($request),
        );

        return (new WorkflowRunResource($run->refresh()))
            ->response()
            ->setStatusCode(202);
    }
}

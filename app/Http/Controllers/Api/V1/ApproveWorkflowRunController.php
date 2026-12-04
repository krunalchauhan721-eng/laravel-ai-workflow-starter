<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Workflows\Actions\ApproveWorkflowRunAction;
use App\Domain\Workflows\Models\WorkflowRun;
use App\Http\Controllers\Controller;
use App\Http\Resources\WorkflowRunResource;
use Illuminate\Http\Request;

final class ApproveWorkflowRunController extends Controller
{
    public function __invoke(
        Request $request,
        WorkflowRun $run,
        ApproveWorkflowRunAction $approveRun,
    ): WorkflowRunResource {
        $this->authorize('approveRun', $run);

        $approved = $approveRun->execute(
            run: $run,
            approvedById: (int) $request->user()->getKey(),
        );

        return new WorkflowRunResource($approved);
    }
}

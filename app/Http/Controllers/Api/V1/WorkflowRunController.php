<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Workflows\Models\Workflow;
use App\Domain\Workflows\Models\WorkflowRun;
use App\Http\Controllers\Controller;
use App\Http\Resources\WorkflowRunResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class WorkflowRunController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Workflow::class);

        $runs = WorkflowRun::query()
            ->forTenant((int) $request->user()->tenant_id)
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', (string) $request->string('status'))
            )
            ->latest('id')
            ->paginate(25);

        return WorkflowRunResource::collection($runs);
    }

    public function show(WorkflowRun $run): WorkflowRunResource
    {
        $this->authorize('viewRun', $run);

        return new WorkflowRunResource($run);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Workflows\Actions\CreateWorkflowAction;
use App\Domain\Workflows\Models\Workflow;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkflowRequest;
use App\Http\Resources\WorkflowResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class WorkflowController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Workflow::class);

        $workflows = Workflow::query()
            ->forTenant((int) $request->user()->tenant_id)
            ->latest('id')
            ->paginate(20);

        return WorkflowResource::collection($workflows);
    }

    public function store(StoreWorkflowRequest $request, CreateWorkflowAction $createWorkflow): JsonResponse
    {
        $this->authorize('create', Workflow::class);

        $workflow = $createWorkflow->execute(
            tenantId: (int) $request->user()->tenant_id,
            attributes: $request->validated(),
        );

        return (new WorkflowResource($workflow))
            ->response()
            ->setStatusCode(201);
    }
}

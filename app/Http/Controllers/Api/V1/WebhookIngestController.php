<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Workflows\Actions\TriggerWorkflowRunAction;
use App\Domain\Workflows\DTOs\TriggerWorkflowData;
use App\Domain\Workflows\Models\Workflow;
use App\Http\Controllers\Controller;
use App\Http\Resources\WorkflowRunResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WebhookIngestController extends Controller
{
    public function __invoke(
        Request $request,
        Workflow $workflow,
        TriggerWorkflowRunAction $triggerRun,
    ): JsonResponse {
        if (! $workflow->is_active) {
            return response()->json(['message' => 'Workflow is inactive.'], 422);
        }

        $signature = (string) $request->header('X-Webhook-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $workflow->webhook_secret);

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $payload = $request->json()->all();
        if ($payload === []) {
            return response()->json(['message' => 'Webhook JSON payload is required.'], 422);
        }

        $run = $triggerRun->execute(
            workflow: $workflow,
            data: TriggerWorkflowData::fromWebhook($request, $payload),
        );

        return (new WorkflowRunResource($run->refresh()))
            ->response()
            ->setStatusCode(202);
    }
}

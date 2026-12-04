<?php

namespace Tests\Unit;

use App\Domain\Workflows\Actions\ApproveWorkflowRunAction;
use App\Domain\Workflows\Enums\AiProvider;
use App\Domain\Workflows\Enums\RunStatus;
use App\Domain\Workflows\Models\Workflow;
use App\Domain\Workflows\Models\WorkflowRun;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

final class ApproveWorkflowRunActionTest extends TestCase
{
    use DatabaseTruncation;

    public function test_it_transitions_awaiting_approval_run_to_completed(): void
    {
        $workflow = Workflow::query()->create([
            'tenant_id' => 1,
            'name' => 'Invoice Approval',
            'slug' => 'invoice-approval',
            'provider' => AiProvider::Sandbox,
            'model' => 'sandbox-v1',
            'system_prompt' => 'Check invoice risk.',
            'requires_approval' => true,
            'webhook_secret' => 'sec',
            'is_active' => true,
        ]);

        $run = WorkflowRun::query()->create([
            'tenant_id' => 1,
            'workflow_id' => $workflow->id,
            'idempotency_key' => 'inv-1',
            'trigger_source' => 'api',
            'status' => RunStatus::AwaitingApproval,
            'provider' => AiProvider::Sandbox,
            'model' => 'sandbox-v1',
            'input_payload' => ['invoice_id' => 42],
        ]);

        $approved = app(ApproveWorkflowRunAction::class)->execute($run, approvedById: 99);

        $this->assertSame(RunStatus::Completed, $approved->status);
        $this->assertSame(99, $approved->approved_by_id);
        $this->assertNotNull($approved->approved_at);
    }

    public function test_it_rejects_approval_when_run_is_not_awaiting_approval(): void
    {
        $workflow = Workflow::query()->create([
            'tenant_id' => 1,
            'name' => 'Auto Workflow',
            'slug' => 'auto-workflow',
            'provider' => AiProvider::Sandbox,
            'model' => 'sandbox-v1',
            'system_prompt' => 'Auto run.',
            'requires_approval' => false,
            'webhook_secret' => 'sec',
            'is_active' => true,
        ]);

        $run = WorkflowRun::query()->create([
            'tenant_id' => 1,
            'workflow_id' => $workflow->id,
            'idempotency_key' => 'auto-1',
            'trigger_source' => 'api',
            'status' => RunStatus::Completed,
            'provider' => AiProvider::Sandbox,
            'model' => 'sandbox-v1',
            'input_payload' => ['ping' => true],
        ]);

        $this->expectException(DomainException::class);

        app(ApproveWorkflowRunAction::class)->execute($run, approvedById: 99);
    }
}

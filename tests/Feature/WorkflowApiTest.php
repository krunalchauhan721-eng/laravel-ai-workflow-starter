<?php

namespace Tests\Feature;

use App\Domain\Workflows\Enums\AiProvider;
use App\Domain\Workflows\Enums\RunStatus;
use App\Domain\Workflows\Models\Workflow;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class WorkflowApiTest extends TestCase
{
    use DatabaseMigrations;

    public function test_admin_can_create_and_trigger_sandbox_workflow(): void
    {
        $admin = $this->createUser(tenantId: 1, role: 'admin', email: 'admin@tenant1.test');

        $createResponse = $this->actingAs($admin)->postJson('/api/v1/workflows', [
            'name' => 'Support Ticket Triage',
            'provider' => AiProvider::Sandbox->value,
            'model' => 'sandbox-v1',
            'system_prompt' => 'Classify support severity and recommended queue.',
            'requires_approval' => false,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'Support Ticket Triage')
            ->assertJsonPath('data.provider', 'sandbox');

        $slug = (string) $createResponse->json('data.slug');

        $triggerResponse = $this->actingAs($admin)
            ->withHeader('X-Idempotency-Key', 'ticket-1001')
            ->postJson("/api/v1/workflows/{$slug}/trigger", [
                'payload' => [
                    'subject' => 'Urgent payment gateway outage',
                    'customer_tier' => 'enterprise',
                ],
            ]);

        $triggerResponse->assertStatus(202)
            ->assertJsonPath('data.status', RunStatus::Completed->value)
            ->assertJsonPath('data.output_payload.priority', 'high')
            ->assertJsonPath('data.output_payload.recommended_action', 'escalate_to_oncall');
    }

    public function test_non_admin_cannot_create_workflow_or_cross_tenant_trigger(): void
    {
        $member = $this->createUser(tenantId: 1, role: 'member', email: 'member@tenant1.test');
        $otherTenantUser = $this->createUser(tenantId: 2, role: 'admin', email: 'admin@tenant2.test');

        $this->actingAs($member)
            ->postJson('/api/v1/workflows', [
                'name' => 'Blocked Workflow',
                'system_prompt' => 'Test prompt',
            ])
            ->assertForbidden();

        $workflow = Workflow::query()->create([
            'tenant_id' => 1,
            'name' => 'Tenant 1 Only',
            'slug' => 'tenant-1-only',
            'provider' => AiProvider::Sandbox,
            'model' => 'sandbox-v1',
            'system_prompt' => 'Triage input.',
            'requires_approval' => false,
            'webhook_secret' => 'secret-1',
            'is_active' => true,
        ]);

        $this->actingAs($otherTenantUser)
            ->postJson("/api/v1/workflows/{$workflow->slug}/trigger", [
                'payload' => ['hello' => 'world'],
            ])
            ->assertForbidden();
    }

    private function createUser(int $tenantId, string $role, string $email): User
    {
        return User::query()->create([
            'tenant_id' => $tenantId,
            'name' => 'Test User',
            'email' => $email,
            'role' => $role,
            'password' => Hash::make('password'),
        ]);
    }
}

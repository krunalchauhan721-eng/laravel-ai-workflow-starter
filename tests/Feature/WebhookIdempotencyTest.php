<?php

namespace Tests\Feature;

use App\Domain\Workflows\Enums\AiProvider;
use App\Domain\Workflows\Models\Workflow;
use App\Domain\Workflows\Models\WorkflowRun;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

final class WebhookIdempotencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_signed_webhook_executes_once_per_idempotency_key(): void
    {
        $workflow = Workflow::query()->create([
            'tenant_id' => 1,
            'name' => 'Webhook Triage',
            'slug' => 'webhook-triage',
            'provider' => AiProvider::Sandbox,
            'model' => 'sandbox-v1',
            'system_prompt' => 'Classify incoming webhook event.',
            'requires_approval' => false,
            'webhook_secret' => 'super-secret-signing-key',
            'is_active' => true,
        ]);

        $payload = ['event' => 'invoice.created', 'amount' => 4500];
        $rawBody = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $rawBody, $workflow->webhook_secret);

        $first = $this->withHeaders([
            'X-Webhook-Signature' => $signature,
            'X-Idempotency-Key' => 'evt-9001',
        ])->postJson("/api/v1/webhooks/{$workflow->slug}", $payload);

        $second = $this->withHeaders([
            'X-Webhook-Signature' => $signature,
            'X-Idempotency-Key' => 'evt-9001',
        ])->postJson("/api/v1/webhooks/{$workflow->slug}", $payload);

        $first->assertStatus(202);
        $second->assertStatus(202);

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, WorkflowRun::query()->count());
    }

    public function test_invalid_webhook_signature_is_rejected(): void
    {
        $workflow = Workflow::query()->create([
            'tenant_id' => 1,
            'name' => 'Signed Only',
            'slug' => 'signed-only',
            'provider' => AiProvider::Sandbox,
            'model' => 'sandbox-v1',
            'system_prompt' => 'Test',
            'requires_approval' => false,
            'webhook_secret' => 'expected-secret',
            'is_active' => true,
        ]);

        $this->withHeader('X-Webhook-Signature', 'invalid-signature')
            ->postJson("/api/v1/webhooks/{$workflow->slug}", ['event' => 'ping'])
            ->assertUnauthorized();
    }
}

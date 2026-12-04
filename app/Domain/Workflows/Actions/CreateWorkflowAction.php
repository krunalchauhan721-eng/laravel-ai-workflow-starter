<?php

namespace App\Domain\Workflows\Actions;

use App\Domain\Workflows\Enums\AiProvider;
use App\Domain\Workflows\Models\Workflow;
use Illuminate\Support\Str;

final class CreateWorkflowAction
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function execute(int $tenantId, array $attributes): Workflow
    {
        $slugBase = Str::slug((string) $attributes['name']);
        $slug = $slugBase.'-'.Str::lower(Str::random(6));

        return Workflow::query()->create([
            'tenant_id' => $tenantId,
            'name' => $attributes['name'],
            'slug' => $slug,
            'provider' => AiProvider::from((string) ($attributes['provider'] ?? AiProvider::Sandbox->value)),
            'model' => (string) ($attributes['model'] ?? 'sandbox-v1'),
            'system_prompt' => $attributes['system_prompt'],
            'requires_approval' => (bool) ($attributes['requires_approval'] ?? false),
            'webhook_secret' => Str::random(40),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
        ]);
    }
}

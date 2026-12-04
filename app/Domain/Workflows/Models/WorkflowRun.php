<?php

namespace App\Domain\Workflows\Models;

use App\Domain\Workflows\Enums\AiProvider;
use App\Domain\Workflows\Enums\RunStatus;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowRun extends Model
{
    protected $fillable = [
        'tenant_id',
        'workflow_id',
        'idempotency_key',
        'trigger_source',
        'status',
        'provider',
        'model',
        'input_payload',
        'output_payload',
        'input_tokens',
        'output_tokens',
        'latency_ms',
        'error_message',
        'approved_by_id',
        'approved_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'workflow_id' => 'integer',
            'status' => RunStatus::class,
            'provider' => AiProvider::class,
            'input_payload' => 'array',
            'output_payload' => 'array',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'latency_ms' => 'integer',
            'approved_by_id' => 'integer',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function approve(int $approvedById): void
    {
        if ($this->status !== RunStatus::AwaitingApproval) {
            throw new DomainException("Workflow run {$this->id} is not awaiting approval.");
        }

        $this->forceFill([
            'status' => RunStatus::Completed,
            'approved_by_id' => $approvedById,
            'approved_at' => now(),
            'completed_at' => now(),
        ])->save();
    }
}

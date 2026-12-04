<?php

namespace App\Domain\Workflows\Models;

use App\Domain\Workflows\Enums\AiProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workflow extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'provider',
        'model',
        'system_prompt',
        'requires_approval',
        'webhook_secret',
        'is_active',
    ];

    protected $hidden = [
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'provider' => AiProvider::class,
            'requires_approval' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function runs(): HasMany
    {
        return $this->hasMany(WorkflowRun::class);
    }

    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}

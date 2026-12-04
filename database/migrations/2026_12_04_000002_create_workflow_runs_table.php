<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->foreignId('workflow_id')->constrained('workflows')->cascadeOnDelete();
            $table->string('idempotency_key', 128);
            $table->string('trigger_source', 32)->default('api');
            $table->string('status', 32)->default('queued');
            $table->string('provider', 32);
            $table->string('model', 80);
            $table->json('input_payload');
            $table->json('output_payload')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->text('error_message')->nullable();
            $table->unsignedBigInteger('approved_by_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['workflow_id', 'idempotency_key'], 'workflow_runs_idempotency_uq');
            $table->index(['workflow_id', 'status', 'created_at'], 'workflow_runs_lookup_idx');
            $table->index(['tenant_id', 'created_at'], 'workflow_runs_tenant_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_runs');
    }
};

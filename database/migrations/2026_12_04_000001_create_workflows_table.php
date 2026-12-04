<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('provider', 32)->default('sandbox');
            $table->string('model', 80)->default('sandbox-v1');
            $table->text('system_prompt');
            $table->boolean('requires_approval')->default(false);
            $table->string('webhook_secret', 128);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active'], 'workflows_tenant_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflows');
    }
};

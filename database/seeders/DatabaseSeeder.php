<?php

namespace Database\Seeders;

use App\Domain\Workflows\Enums\AiProvider;
use App\Domain\Workflows\Models\Workflow;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'tenant_id' => 1,
                'name' => 'Demo Admin',
                'role' => 'admin',
                'password' => Hash::make('password'),
            ]
        );

        Workflow::query()->updateOrCreate(
            ['slug' => 'support-ticket-triage'],
            [
                'tenant_id' => 1,
                'name' => 'Support Ticket Triage',
                'provider' => AiProvider::Sandbox,
                'model' => 'sandbox-v1',
                'system_prompt' => 'Classify incoming support ticket severity, category, and recommended routing queue.',
                'requires_approval' => false,
                'webhook_secret' => 'demo-webhook-secret-change-me',
                'is_active' => true,
            ]
        );

        Workflow::query()->updateOrCreate(
            ['slug' => 'invoice-risk-approval'],
            [
                'tenant_id' => 1,
                'name' => 'Invoice Risk Approval',
                'provider' => AiProvider::Sandbox,
                'model' => 'sandbox-v1',
                'system_prompt' => 'Analyze invoice payload for anomalies and recommend approval or escalation.',
                'requires_approval' => true,
                'webhook_secret' => 'demo-invoice-secret-change-me',
                'is_active' => true,
            ]
        );
    }
}

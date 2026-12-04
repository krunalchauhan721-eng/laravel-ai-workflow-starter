<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('app:health', function (): void {
    $this->info('Laravel AI Workflow Starter is ready.');
})->purpose('Display application readiness status');

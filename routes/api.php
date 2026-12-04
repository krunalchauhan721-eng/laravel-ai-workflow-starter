<?php

use App\Http\Controllers\Api\V1\ApproveWorkflowRunController;
use App\Http\Controllers\Api\V1\TriggerWorkflowController;
use App\Http\Controllers\Api\V1\WebhookIngestController;
use App\Http\Controllers\Api\V1\WorkflowController;
use App\Http\Controllers\Api\V1\WorkflowRunController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public signed webhook ingestion (verified via HMAC-SHA256 X-Webhook-Signature)
    Route::post('/webhooks/{workflow:slug}', WebhookIngestController::class)
        ->name('api.v1.webhooks.ingest');

    Route::middleware('auth')->group(function (): void {
        Route::get('/workflows', [WorkflowController::class, 'index']);
        Route::post('/workflows', [WorkflowController::class, 'store']);
        Route::post('/workflows/{workflow:slug}/trigger', TriggerWorkflowController::class);

        Route::get('/runs', [WorkflowRunController::class, 'index']);
        Route::get('/runs/{run}', [WorkflowRunController::class, 'show']);
        Route::post('/runs/{run}/approve', ApproveWorkflowRunController::class);
    });
});

<?php

declare(strict_types=1);

use App\Http\Controllers\API\AiController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\AutonomousLoopController;
use App\Http\Controllers\API\DemoSimulatorController;
use App\Http\Controllers\API\HealthController;
use App\Http\Controllers\API\IntegrationsController;
use App\Http\Controllers\API\SecurityController;
use App\Http\Controllers\API\WebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', [HealthController::class, 'show']);
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:15,1');

    Route::prefix('webhooks')->group(function (): void {
        Route::post('/telegram', [WebhookController::class, 'telegram']);
        Route::post('/whatsapp', [WebhookController::class, 'whatsapp']);
        Route::post('/github', [WebhookController::class, 'github']);
        Route::post('/gitlab', [WebhookController::class, 'gitlab']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::middleware('permission:manage_rbac')->group(function (): void {
            Route::get('/roles', [SecurityController::class, 'roles']);
            Route::put('/roles/{roleId}', [SecurityController::class, 'updateRole']);
            Route::get('/permissions', [SecurityController::class, 'permissions']);
        });

        Route::get('/audit-logs', [SecurityController::class, 'auditLogs'])
            ->middleware('permission:view_audit_logs');

        Route::middleware('permission:manage_ai')->group(function (): void {
            Route::get('/ai/providers', [AiController::class, 'providerOverview']);
            Route::post('/ai/providers/sync-models', [AiController::class, 'syncModels']);
            Route::get('/ai/configs', [AiController::class, 'configs']);
            Route::put('/ai/configs/{agentKey}', [AiController::class, 'updateConfig']);
            Route::get('/ai/prompts', [AiController::class, 'prompts']);
            Route::post('/ai/prompts', [AiController::class, 'storePrompt']);
            Route::patch('/ai/prompts/{promptId}/activate', [AiController::class, 'activatePrompt']);
            Route::get('/ai/logs', [AiController::class, 'logs']);
            Route::get('/ai/memories', [AiController::class, 'memories']);
        });

        Route::post('/ai/rebalance/scan', [AiController::class, 'scanRebalance'])
            ->middleware('permission:manage_ai|manage_team_workload');
        Route::patch('/ai/rebalance/{recommendationId}', [AiController::class, 'decideRebalance'])
            ->middleware('permission:manage_ai|manage_team_workload|manage_projects');

        Route::middleware('permission:manage_projects')->group(function (): void {
            Route::post('/projects/{projectId}/ai-breakdown', [AutonomousLoopController::class, 'generateProjectBreakdown']);
            Route::post('/projects/{projectId}/publish', [AutonomousLoopController::class, 'publishProject']);
            Route::post('/projects/{projectId}/sync-git', [AutonomousLoopController::class, 'syncProjectGit']);
        });

        Route::post('/tasks/{taskId}/reports', [AutonomousLoopController::class, 'submitTaskReport'])
            ->middleware('permission:submit_own_reports');

        Route::middleware('permission:approve_reports')->group(function (): void {
            Route::post('/approvals/{reportId}/decide', [AutonomousLoopController::class, 'decideApproval']);
            Route::post('/disputes/{disputeId}/mediate', [AutonomousLoopController::class, 'mediateDispute']);
        });

        Route::post('/integrations/pairing-code', [IntegrationsController::class, 'generatePairingCode']);
        Route::get('/integrations/identities', [IntegrationsController::class, 'identities']);

        Route::middleware('permission:manage_integrations')->group(function (): void {
            Route::get('/integrations/channels', [IntegrationsController::class, 'channels']);
            Route::put('/integrations/channels/{channelId}', [IntegrationsController::class, 'updateChannel']);
            Route::post('/integrations/channels/{channelId}/test', [IntegrationsController::class, 'testChannel']);
            Route::get('/integrations/logs', [IntegrationsController::class, 'logs']);
            Route::post('/integrations/logs/{logId}/replay', [IntegrationsController::class, 'replay']);
        });

        Route::middleware('permission:run_demo_simulator')->prefix('demo')->group(function (): void {
            Route::get('/state', [DemoSimulatorController::class, 'state']);
            Route::post('/simulate-0400', [DemoSimulatorController::class, 'simulate0400']);
            Route::post('/simulate-git-pr', [DemoSimulatorController::class, 'simulateGitPr']);
            Route::post('/simulate-1200', [DemoSimulatorController::class, 'simulate1200']);
            Route::post('/simulate-1700', [DemoSimulatorController::class, 'simulate1700']);
            Route::post('/simulate-burnout', [DemoSimulatorController::class, 'simulateBurnout']);
            Route::post('/reset', [DemoSimulatorController::class, 'reset']);
        });
    });
});

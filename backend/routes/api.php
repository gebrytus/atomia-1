<?php

declare(strict_types=1);

use App\Http\Controllers\API\AiController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\BranchController;
use App\Http\Controllers\API\CompanyController;
use App\Http\Controllers\API\DepartmentController;
use App\Http\Controllers\API\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', [HealthController::class, 'show']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/ai/configs', [AiController::class, 'configs']);
        Route::post('/ai/providers/sync-models', [AiController::class, 'syncModels']);

        Route::middleware('permission:companies.view')->group(function (): void {
            Route::get('/companies', [CompanyController::class, 'index']);
            Route::get('/companies/{company}', [CompanyController::class, 'show']);
        });
        Route::post('/companies', [CompanyController::class, 'store'])->middleware('permission:companies.create');
        Route::match(['put', 'patch'], '/companies/{company}', [CompanyController::class, 'update'])->middleware('permission:companies.update');
        Route::delete('/companies/{company}', [CompanyController::class, 'destroy'])->middleware('permission:companies.delete');

        Route::middleware('permission:branches.view')->group(function (): void {
            Route::get('/branches', [BranchController::class, 'index']);
            Route::get('/branches/{branch}', [BranchController::class, 'show']);
        });
        Route::post('/branches', [BranchController::class, 'store'])->middleware('permission:branches.create');
        Route::match(['put', 'patch'], '/branches/{branch}', [BranchController::class, 'update'])->middleware('permission:branches.update');
        Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->middleware('permission:branches.delete');

        Route::middleware('permission:departments.view')->group(function (): void {
            Route::get('/departments', [DepartmentController::class, 'index']);
            Route::get('/departments/{department}', [DepartmentController::class, 'show']);
        });
        Route::post('/departments', [DepartmentController::class, 'store'])->middleware('permission:departments.create');
        Route::match(['put', 'patch'], '/departments/{department}', [DepartmentController::class, 'update'])->middleware('permission:departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->middleware('permission:departments.delete');
    });
});

<?php

use App\Http\Controllers\AutomationRuleController;
use App\Http\Controllers\BusinessHoursController;
use App\Http\Controllers\RetentionController;
use Illuminate\Support\Facades\Route;

// Automation rules, business hours and data retention (all admin only).
Route::middleware(['throttle:api', 'mcp.reject', 'auth:sanctum'])->group(function (): void {
    Route::apiResource('automation-rules', AutomationRuleController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['automation-rules' => 'rule'])
        ->whereNumber('rule');

    Route::get('/business-hours', [BusinessHoursController::class, 'show']);
    Route::put('/business-hours', [BusinessHoursController::class, 'update']);
    Route::delete('/business-hours', [BusinessHoursController::class, 'destroy']);

    Route::get('/retention', [RetentionController::class, 'show']);
    Route::put('/retention', [RetentionController::class, 'update']);
});

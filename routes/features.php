<?php

use App\Http\Controllers\ArticleDraftController;
use App\Http\Controllers\Scim\TokenController;
use App\Http\Controllers\Scim\UserController;
use App\Http\Controllers\TicketFieldController;
use App\Http\Middleware\AuthenticateScim;
use Illuminate\Support\Facades\Route;

// Loaded from routes/api.php.

Route::middleware(['throttle:scim', AuthenticateScim::class])->prefix('scim/v2')->group(function (): void {
    Route::get('/Users', [UserController::class, 'index']);
    Route::post('/Users', [UserController::class, 'store']);
    Route::get('/Users/{user}', [UserController::class, 'show'])->whereNumber('user');
    Route::put('/Users/{user}', [UserController::class, 'replace'])->whereNumber('user');
    Route::patch('/Users/{user}', [UserController::class, 'patch'])->whereNumber('user');
    Route::delete('/Users/{user}', [UserController::class, 'destroy'])->whereNumber('user');
});

Route::middleware(['throttle:api', 'mcp.reject', 'auth:sanctum'])->group(function (): void {
    Route::get('/scim-token', [TokenController::class, 'show']);
    Route::post('/scim-token', [TokenController::class, 'store'])->middleware('throttle:register');
    Route::delete('/scim-token', [TokenController::class, 'destroy']);

    Route::apiResource('ticket-fields', TicketFieldController::class)->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['ticket-fields' => 'field'])->whereNumber('field');
    Route::get('/tickets/{ticket}/fields', [TicketFieldController::class, 'values']);
    Route::put('/tickets/{ticket}/fields', [TicketFieldController::class, 'updateValues']);

    Route::post('/tickets/{ticket}/article-draft', [ArticleDraftController::class, 'store'])->middleware('throttle:summarize');
});

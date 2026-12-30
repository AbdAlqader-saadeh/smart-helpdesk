<?php

use App\Http\Controllers\CannedResponseController;
use App\Http\Controllers\TicketMergeController;
use App\Http\Controllers\TicketTagController;
use App\Http\Controllers\TicketViewerController;
use Illuminate\Support\Facades\Route;

// Loaded inside the authenticated group of routes/api.php.
Route::get('/tags', [TicketTagController::class, 'all']);
Route::get('/tickets/{ticket}/tags', [TicketTagController::class, 'index']);
Route::post('/tickets/{ticket}/tags', [TicketTagController::class, 'store']);
Route::delete('/tickets/{ticket}/tags/{tag}', [TicketTagController::class, 'destroy']);

Route::apiResource('canned-responses', CannedResponseController::class)->only(['index', 'store', 'destroy']);

Route::get('/tickets/{ticket}/merge-candidates', [TicketMergeController::class, 'candidates']);
Route::post('/tickets/{ticket}/merge', [TicketMergeController::class, 'store']);

Route::post('/tickets/{ticket}/viewing', TicketViewerController::class);

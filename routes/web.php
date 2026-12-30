<?php

use App\Http\Controllers\HelpCenterController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\WidgetController;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public help center.
Route::middleware('throttle:help')->group(function (): void {
    Route::get('/help/{organization}', [HelpCenterController::class, 'index']);
    Route::get('/help/{organization}/{article}', [HelpCenterController::class, 'show']);
});

Route::middleware('throttle:web')->group(function (): void {
    Route::view('/', 'welcome')->name('home');
    Route::view('/login', 'auth', ['initialMode' => 'login'])->name('login');
    Route::view('/register', 'auth', ['initialMode' => 'register'])->name('register');
    Route::get('/register/{company}', fn (string $company) => view('auth', [
        'initialMode' => 'register',
        'company' => Organization::where('slug', $company)->firstOrFail(),
    ]))->name('register.company');
    Route::view('/forgot-password', 'account', ['mode' => 'forgot'])->name('password.request');
    Route::get('/reset-password/{token}', fn (string $token) => view('account', ['mode' => 'reset', 'token' => $token]))->name('password.reset');
    Route::get('/invite/{token}', fn (string $token) => view('account', ['mode' => 'invite', 'token' => $token]))->name('invite');
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/widget/{key}', [WidgetController::class, 'show']);
    Route::view('/analytics', 'analytics')->name('analytics');
    Route::get('/sso', fn (Request $request) => view('sso', ['org' => $request->string('org')->toString(), 'failed' => $request->string('failed')->toString()]));
    Route::get('/sso/callback', [SsoController::class, 'callback'])->middleware('throttle:20,1');
    Route::get('/sso/{slug}', [SsoController::class, 'redirect'])->middleware('throttle:20,1');
    Route::view('/security', 'security')->name('security');
    Route::view('/settings', 'settings')->name('settings');
    Route::view('/assistant', 'assistant')->name('assistant');
    Route::view('/knowledge-base', 'knowledge-base')->name('knowledge-base');
    Route::get('/tickets/{ticket}', fn (int $ticket) => view('ticket-detail', ['ticketId' => $ticket]))
        ->whereNumber('ticket')
        ->name('tickets.detail');
});

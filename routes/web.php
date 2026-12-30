<?php

use Illuminate\Support\Facades\Route;

Route::middleware('throttle:web')->group(function (): void {
    Route::view('/', 'welcome')->name('home');
    Route::view('/login', 'auth', ['initialMode' => 'login'])->name('login');
    Route::view('/register', 'auth', ['initialMode' => 'register'])->name('register');
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::view('/assistant', 'assistant')->name('assistant');
    Route::view('/knowledge-base', 'knowledge-base')->name('knowledge-base');
    Route::get('/tickets/{ticket}', fn (int $ticket) => view('ticket-detail', ['ticketId' => $ticket]))
        ->whereNumber('ticket')
        ->name('tickets.detail');
});

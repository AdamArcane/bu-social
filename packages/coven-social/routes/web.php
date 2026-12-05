<?php

use Coven\Social\Http\Middleware\EnsureOnboarded;
use Coven\Social\Livewire\Home;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:sanctum', config('jetstream.auth_session', 'auth.session'), EnsureOnboarded::class])
    ->group(function (): void {
        Route::livewire('/home', Home::class)->name('coven.home');
    });

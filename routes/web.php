<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Authenticated home — super admins land in the "admin" panel, members who have not
// finished onboarding go to the welcome flow, and everyone else lands on Coven's social home.
Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user instanceof User && $user->isSuperAdmin()) {
        $panel = Filament::getPanel('admin');
        $tenant = $user->getDefaultTenant($panel);

        return redirect($tenant !== null ? $panel->getUrl($tenant) : '/'.$panel->getPath());
    }

    if ($user instanceof User && $user->onboarding_completed_at === null) {
        return redirect()->route(Route::has('coven.welcome') ? 'coven.welcome' : 'filament.app.pages.setup-account');
    }

    return redirect()->route('coven.home');
})->middleware(['auth:sanctum', config('jetstream.auth_session')])->name('dashboard');

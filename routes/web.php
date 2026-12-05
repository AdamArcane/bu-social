<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Authenticated home — super admins land in the "admin" panel, everyone else in
// Coven's social home (packages/coven-social).
Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user instanceof User && $user->isSuperAdmin()) {
        $panel = Filament::getPanel('admin');
        $tenant = $user->getDefaultTenant($panel);

        return redirect($tenant !== null ? $panel->getUrl($tenant) : '/'.$panel->getPath());
    }

    if ($user instanceof User && $user->onboarding_completed_at === null) {
        return redirect()->route('filament.app.pages.setup-account');
    }

    return redirect()->route('coven.home');
})->middleware(['auth:sanctum', config('jetstream.auth_session')])->name('dashboard');

<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

// The public front door. Signed-in members have nothing to do here, so they go straight on to their Home.
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('bu::pages.landing');
});

// The way in after signing in, and where the mobile app launches (mobile/capacitor.config.json), so guests
// get the sign-in page. Members who have not finished onboarding go to the welcome flow, everyone else,
// admins included, to bu's social home. The Filament panels are only reached by their own URLs.
Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user instanceof User && $user->onboarding_completed_at === null) {
        return redirect()->route(Route::has('bu.welcome') ? 'bu.welcome' : 'filament.app.pages.setup-account');
    }

    return redirect()->route('bu.home');
})->middleware(['auth:sanctum', config('jetstream.auth_session')])->name('dashboard');

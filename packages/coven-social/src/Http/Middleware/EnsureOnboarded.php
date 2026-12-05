<?php

declare(strict_types=1);

namespace Coven\Social\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a user who has not finished account setup to the host's setup page first,
 * mirroring the host's /dashboard redirect so the two entry points agree.
 */
final class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null
            && array_key_exists('onboarding_completed_at', $user->getAttributes())
            && $user->getAttribute('onboarding_completed_at') === null
            && Route::has('filament.app.pages.setup-account')) {
            return redirect()->route('filament.app.pages.setup-account');
        }

        return $next($request);
    }
}

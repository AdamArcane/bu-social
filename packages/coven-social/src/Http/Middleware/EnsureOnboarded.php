<?php

declare(strict_types=1);

namespace Coven\Social\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a member who has not finished the welcome flow to /welcome first, mirroring the
 * host's /dashboard redirect so the two entry points agree.
 */
final class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null
            && array_key_exists('onboarding_completed_at', $user->getAttributes())
            && $user->getAttribute('onboarding_completed_at') === null
            && Route::has('coven.welcome')) {
            return redirect()->route('coven.welcome');
        }

        return $next($request);
    }
}

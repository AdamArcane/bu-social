<?php

declare(strict_types=1);

namespace Coven\Social\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a member whose profile a moderator suspended, and tells them why on the
 * sign-in page. Suspension is set from the reports queue.
 */
final class EnsureNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $this->isSuspended((int) $user->getAuthIdentifier())) {
            Auth::guard('web')->logout();
            // auth:sanctum makes a request guard the default and it keeps the user it resolved.
            Auth::forgetGuards();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('This account is paused while our team looks into a report. If you think this is a mistake, reply to any email from us.'));
        }

        return $next($request);
    }

    private function isSuspended(int $userId): bool
    {
        return Profile::query()
            ->where('user_id', $userId)
            ->where('lifecycle_state', 'suspended')
            ->exists();
    }
}

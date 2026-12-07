<?php

declare(strict_types=1);

namespace bu\Social\Http\Middleware;

use bu\Social\Accounts\AccountRestrictions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a member whose account a moderator paused or closed, and takes them to the page that says
 * why and how to appeal. They are not signed in there: the session only remembers who they are, which
 * is enough to show their own status and to let them appeal or leave.
 */
final class EnsureNotSuspended
{
    public const SESSION_KEY = 'bu.restricted_user';

    public function __construct(private AccountRestrictions $restrictions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $this->restrictions->inForceFor((int) $user->getAuthIdentifier()) !== null) {
            $userId = $user->getAuthIdentifier();

            Auth::guard('web')->logout();
            // auth:sanctum makes a request guard the default and it keeps the user it resolved.
            Auth::forgetGuards();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put(self::SESSION_KEY, $userId);

            return redirect()->route('bu.account.status');
        }

        return $next($request);
    }
}

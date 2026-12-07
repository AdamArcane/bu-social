<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Http\Middleware\EnsureNotSuspended;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The signed link in an account email: it only opens the status page, for the one member it was made for. */
final class AccountStatusLinkController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->session()->put(EnsureNotSuspended::SESSION_KEY, (int) $request->query('user'));

        return redirect()->route('bu.account.status');
    }
}

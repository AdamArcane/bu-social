<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Digest\DigestPreferences;
use Illuminate\Contracts\View\View;

/**
 * The signed link in every digest, which also answers the one-click POST that mail apps send.
 * No sign-in: the signature says whose digest to stop.
 */
final class DigestUnsubscribeController
{
    public function __invoke(string $profile, DigestPreferences $preferences): View
    {
        $preferences->set($profile, false);

        return view('bu::pages.digest-unsubscribed');
    }
}

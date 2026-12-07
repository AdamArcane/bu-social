<?php

declare(strict_types=1);

namespace bu\Social\Http\Controllers;

use bu\Social\Donations\Donations;
use Illuminate\Contracts\View\View;

/** "Keep BeU Social running": why donations exist and where to give. Missing while no link is set. */
final class SupportUsController
{
    public function __invoke(): View
    {
        abort_unless(Donations::enabled(), 404);

        return view('bu::pages.support-us', [
            'url' => Donations::url(),
            'monthlyUrl' => Donations::monthlyUrl(),
            'monthlyLabel' => (string) config('bu.donations.monthly_label', 'Give monthly'),
            'host' => Donations::host(Donations::url()),
            'monthlyCost' => Donations::monthlyCost(),
            'costs' => Donations::costs(),
        ]);
    }
}

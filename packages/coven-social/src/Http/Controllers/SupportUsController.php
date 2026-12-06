<?php

declare(strict_types=1);

namespace Coven\Social\Http\Controllers;

use Coven\Social\Donations\Donations;
use Illuminate\Contracts\View\View;

/** "Keep BU Social running": why donations exist and where to give. Missing while no link is set. */
final class SupportUsController
{
    public function __invoke(): View
    {
        abort_unless(Donations::enabled(), 404);

        return view('coven::pages.support-us', [
            'url' => Donations::url(),
            'monthlyUrl' => Donations::monthlyUrl(),
            'monthlyLabel' => (string) config('coven.donations.monthly_label', 'Give monthly'),
            'host' => Donations::host(Donations::url()),
            'monthlyCost' => Donations::monthlyCost(),
            'costs' => Donations::costs(),
        ]);
    }
}

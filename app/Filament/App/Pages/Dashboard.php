<?php

namespace App\Filament\App\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * The member home now lives in the Coven shell (/home), where posts from people you
 * follow and discussions from your groups share one feed. This page is the /app
 * panel's front door, so it only sends people there.
 */
final class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Home';

    protected static ?string $slug = 'home-feed';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.app.pages.home-feed';

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);

        $this->redirectRoute('coven.home');
    }
}

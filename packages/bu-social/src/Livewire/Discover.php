<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Promotions\Promotions;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Every campaign running now, for phones, where the sidebar card does not fit. */
final class Discover extends Component
{
    public function mount(): void
    {
        abort_unless(Promotions::enabled(), 404);
    }

    public function render(): View
    {
        return view('bu::livewire.discover', ['campaigns' => Promotions::eligible()])
            ->layout('bu::layouts.app', ['title' => __('Discover')]);
    }
}

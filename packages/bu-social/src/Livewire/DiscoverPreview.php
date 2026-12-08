<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Promotions\Campaign;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** How a campaign looks to members, in the real shell, for the super admin editing it. Works for any status. */
final class DiscoverPreview extends Component
{
    public Campaign $campaign;

    public function mount(Campaign $campaign): void
    {
        Gate::authorize('view', $campaign);
        $this->campaign = $campaign;
    }

    public function render(): View
    {
        return view('bu::livewire.discover-preview')->layout('bu::layouts.app', ['title' => __('Preview')]);
    }
}

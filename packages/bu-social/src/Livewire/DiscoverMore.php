<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Promotions\Promotions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The Home sidebar's one Discover More card. When several campaigns are eligible one is picked at
 * random, once, when the sidebar loads, and kept for as long as the page stays open. Each render
 * asks again whether it is still eligible and shows nothing if it is not.
 */
final class DiscoverMore extends Component
{
    #[Locked]
    public ?int $campaignId = null;

    public function mount(): void
    {
        $this->campaignId = Promotions::eligible()->shuffle()->first()?->getKey();
    }

    public function render(): View
    {
        return view('bu::livewire.discover-more', [
            'campaign' => $this->campaignId === null ? null : Promotions::find($this->campaignId),
        ]);
    }
}

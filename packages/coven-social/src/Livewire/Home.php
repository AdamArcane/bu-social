<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Coven\Social\Feed\HomeTimeline;
use Illuminate\Contracts\View\View;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Livewire\Attributes\On;
use Livewire\Component;

final class Home extends Component
{
    public int $limit = 0;

    public function mount(): void
    {
        $this->limit = $this->pageSize();
    }

    public function loadMore(): void
    {
        $this->limit += $this->pageSize();
    }

    #[On('coven-post-published')]
    public function refreshFeed(): void
    {
        // Re-rendering re-reads the feed; the author's new entry is already written.
    }

    public function render(): View
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());
        $timeline = app(HomeTimeline::class);

        // One extra row tells us whether "load more" has anything to load.
        $posts = $timeline->forViewer($viewer, $this->limit + 1);

        return view('coven::livewire.home', [
            'posts' => $posts->take($this->limit),
            'hasMore' => $posts->count() > $this->limit,
            'viewer' => $viewer,
        ])->layout('coven::layouts.app', ['title' => __('Home')]);
    }

    private function pageSize(): int
    {
        return max(1, (int) config('coven.feed.page_size', 20));
    }
}

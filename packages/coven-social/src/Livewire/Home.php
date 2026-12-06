<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\StarterGroupAccess;
use Coven\Social\Feed\MixedTimeline;
use Coven\Social\Onboarding\FirstWeek;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Liberu\SocialNetwork\Feed\Actions\InteractWithFollowingPost;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Home extends Component
{
    #[Url(as: 'show', except: 'all')]
    public string $show = 'all';

    public int $limit = 0;

    public function mount(): void
    {
        $this->limit = $this->pageSize();
        $this->normalizeShow();
    }

    public function updatedShow(): void
    {
        $this->normalizeShow();
        $this->limit = $this->pageSize();
    }

    public function loadMore(): void
    {
        $this->limit += $this->pageSize();
    }

    public function toggleLike(string $postId, bool $like, InteractWithFollowingPost $interact): void
    {
        try {
            $interact->like($this->viewer(), $postId, $like);
        } catch (ModelNotFoundException) {
            abort(404);
        } catch (InvalidArgumentException) {
            // The like was refused; re-rendering shows the true state again.
        }
    }

    public function dismissFirstWeek(FirstWeek $firstWeek): void
    {
        $firstWeek->dismiss(auth()->user());
    }

    #[On('coven-safety-changed')]
    public function safetyChanged(): void
    {
        // Re-rendering re-reads mutes and blocks.
    }

    #[On('coven-post-published')]
    public function refreshFeed(): void
    {
        // Re-rendering re-reads the feed, so the author's new post is already there.
    }

    public function render(MixedTimeline $timeline): View
    {
        $viewer = $this->viewer();
        $feed = $timeline->forViewer($viewer, $this->limit, $this->show);

        return view('coven::livewire.home', [
            'items' => $feed['items'],
            'firstWeek' => app(FirstWeek::class)->for(auth()->user(), $viewer),
            'hasMore' => $feed['hasMore'],
            'canLike' => Gate::allows('social-network.engagement.create', [$viewer]),
            'filters' => ['all' => __('Everything'), 'people' => __('People'), 'groups' => __('Groups')],
            'joinedGroups' => StarterGroupAccess::groups()
                ->whereIn('id', StarterGroupAccess::memberships($viewer)->where('status', 'active')->select('community_id'))
                ->orderBy('name')->get(['id', 'slug', 'name']),
        ])->layout('coven::layouts.app', ['title' => __('Home')]);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }

    private function normalizeShow(): void
    {
        if (! in_array($this->show, MixedTimeline::SHOW, true)) {
            $this->show = 'all';
        }
    }

    private function pageSize(): int
    {
        return max(1, (int) config('coven.feed.page_size', 20));
    }
}

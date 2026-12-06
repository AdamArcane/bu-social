<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\StarterGroupAccess;
use Carbon\CarbonImmutable;
use Coven\Social\Encouragement\CheckIns;
use Coven\Social\Encouragement\Feeling;
use Coven\Social\Feed\MixedTimeline;
use Coven\Social\Feed\PostInteractions;
use Coven\Social\Live\ClientConfig;
use Coven\Social\Livewire\Concerns\SendsWarmThoughts;
use Coven\Social\Onboarding\FirstWeek;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Home extends Component
{
    use SendsWarmThoughts;

    #[Url(as: 'show', except: 'all')]
    public string $show = 'all';

    public int $limit = 0;

    /**
     * The feed shows what was there when it was loaded. Anything newer waits behind the
     * "new posts" pill, so nothing moves while someone is reading.
     */
    #[Locked]
    public string $loadedAt = '';

    #[Locked]
    public int $newCount = 0;

    public function mount(): void
    {
        $this->limit = $this->pageSize();
        $this->normalizeShow();
        $this->catchUp();
    }

    public function updatedShow(): void
    {
        $this->normalizeShow();
        $this->limit = $this->pageSize();
        $this->catchUp();
    }

    /** Called by the live-updates script on a nudge or every so often while the tab is visible. */
    public function checkForNew(MixedTimeline $timeline): void
    {
        $count = $timeline->countNewSince($this->viewer(), $this->loadedAt(), $this->show, $this->newCap());

        if ($count === $this->newCount) {
            $this->skipRender();

            return;
        }

        $this->newCount = $count;
    }

    /** The pill: bring the new items in and go back to the top. */
    public function showNew(): void
    {
        $this->limit = $this->pageSize();
        $this->catchUp();
        $this->dispatch('coven-feed-top');
    }

    public function loadMore(): void
    {
        $this->limit += $this->pageSize();
    }

    public function toggleLike(string $postId, bool $like, PostInteractions $interact): void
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
        // The author's own post shows at once, along with anything that was waiting.
        $this->catchUp();
    }

    public function render(MixedTimeline $timeline): View
    {
        $viewer = $this->viewer();
        $feed = $timeline->forViewer($viewer, $this->limit, $this->show, $this->loadedAt());

        return view('coven::livewire.home', [
            'items' => $feed['items'],
            'firstWeek' => app(FirstWeek::class)->for(auth()->user(), $viewer),
            'supportInCheckIn' => $this->checkInOffersSupport($viewer),
            'hasMore' => $feed['hasMore'],
            'canLike' => Gate::allows('social-network.engagement.create', [$viewer]),
            'filters' => ['all' => __('Everything'), 'people' => __('People'), 'groups' => __('Groups')],
            'newCap' => $this->newCap(),
            'pollSeconds' => ClientConfig::pollSeconds('feed'),
            'joinedGroups' => StarterGroupAccess::groups()
                ->whereIn('id', StarterGroupAccess::memberships($viewer)->where('status', 'active')->select('community_id'))
                ->orderBy('name')->get(['id', 'slug', 'name', 'icon_path']),
        ])->layout('coven::layouts.app', ['title' => __('Home')]);
    }

    /** True when today's check-in card already points to support, so nothing else on Home repeats it. */
    private function checkInOffersSupport(Profile $viewer): bool
    {
        return CheckIns::settings($viewer)->check_in_card
            && app(CheckIns::class)->today($viewer)?->feeling === Feeling::Heavy;
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }

    /**
     * Whole seconds, because stored times are: everything up to the end of this second is shown,
     * and anything from the next second on counts as new.
     */
    private function catchUp(): void
    {
        $this->loadedAt = now()->startOfSecond()->addSecond()->toIso8601String();
        $this->newCount = 0;
    }

    private function loadedAt(): CarbonImmutable
    {
        return $this->loadedAt === '' ? CarbonImmutable::now()->addSecond() : CarbonImmutable::parse($this->loadedAt)->setTimezone(config('app.timezone'));
    }

    private function newCap(): int
    {
        return max(1, (int) config('coven.live.feed_cap', 20));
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

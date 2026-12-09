<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Encouragement\CheckIns;
use bu\Social\Encouragement\Feeling;
use bu\Social\Feed\MixedTimeline;
use bu\Social\Feed\PostInteractions;
use bu\Social\Live\ClientConfig;
use bu\Social\Livewire\Concerns\SendsWarmThoughts;
use bu\Social\Onboarding\FirstWeek;
use bu\Social\Privacy\Directory;
use bu\Social\Support\Avatar;
use Carbon\CarbonImmutable;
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
        $this->dispatch('bu-feed-top');
    }

    public function loadMore(): void
    {
        $this->limit += $this->pageSize();
    }

    public function react(string $postId, ?string $reaction, PostInteractions $interact): void
    {
        try {
            $interact->react($this->viewer(), $postId, $reaction);
        } catch (ModelNotFoundException) {
            abort(404);
        } catch (InvalidArgumentException) {
            // The reaction was refused; re-rendering shows the true state again.
        }
    }

    public function dismissFirstWeek(FirstWeek $firstWeek): void
    {
        $firstWeek->dismiss(auth()->user());
    }

    #[On('bu-safety-changed')]
    public function safetyChanged(): void
    {
        // Re-rendering re-reads mutes and blocks.
    }

    #[On('bu-post-published')]
    public function refreshFeed(): void
    {
        // The author's own post shows at once, along with anything that was waiting.
        $this->catchUp();
    }

    public function render(MixedTimeline $timeline): View
    {
        $viewer = $this->viewer();
        $feed = $timeline->forViewer($viewer, $this->limit, $this->show, $this->loadedAt());

        return view('bu::livewire.home', [
            'items' => $feed['items'],
            'newMembers' => $this->newMembers($viewer),
            'firstWeek' => app(FirstWeek::class)->for(auth()->user(), $viewer),
            'supportInCheckIn' => $this->checkInOffersSupport($viewer),
            'hasMore' => $feed['hasMore'],
            'canReact' => Gate::allows('social-network.engagement.create', [$viewer]),
            'filters' => ['all' => __('Everything'), 'people' => __('People'), 'groups' => __('Groups')],
            'newCap' => $this->newCap(),
            'pollSeconds' => ClientConfig::pollSeconds('feed'),
        ])->layout('bu::layouts.app', ['title' => __('Home')]);
    }

    /** @return list<array{id: string, name: string, handle: string, avatar: ?string, url: string}> */
    private function newMembers(Profile $viewer): array
    {
        $since = now()->subDays((int) config('bu.welcome.window_days'));

        return app(Directory::class)->newMembers($viewer, $since, 15)
            ->shuffle()
            ->take((int) config('bu.welcome.home_limit'))
            ->map(function (Profile $profile): array {
                $user = $profile->getRelation('user');

                return [
                    'id' => (string) $profile->getKey(),
                    'name' => $user->getAttribute('name') ?: $profile->handle,
                    'handle' => $profile->handle,
                    'avatar' => Avatar::url($profile, $user),
                    'url' => route('bu.profile', ['handle' => $profile->handle]),
                ];
            })->all();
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
        return max(1, (int) config('bu.live.feed_cap', 20));
    }

    private function normalizeShow(): void
    {
        if (! in_array($this->show, MixedTimeline::SHOW, true)) {
            $this->show = 'all';
        }
    }

    private function pageSize(): int
    {
        return max(1, (int) config('bu.feed.page_size', 20));
    }
}

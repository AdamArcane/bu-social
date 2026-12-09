<?php

declare(strict_types=1);

namespace bu\Social\Livewire;

use bu\Social\Encouragement\KindWords;
use bu\Social\Encouragement\Models\WarmThought;
use bu\Social\Encouragement\WarmThoughts;
use bu\Social\Feed\MixedTimeline;
use bu\Social\Feed\PostInteractions;
use bu\Social\Livewire\Concerns\SendsWarmThoughts;
use bu\Social\Messaging\Messenger;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Directory;
use bu\Social\Privacy\Friendships;
use bu\Social\Privacy\PrivacyRefused;
use bu\Social\Privacy\PrivacySettings;
use bu\Social\Profile\ProfileAbout;
use bu\Social\Safety\Moderators;
use bu\Social\Support\Avatar;
use bu\Social\Support\Navigation;
use bu\Social\Support\ProfileCover;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Actions\RemoveFollow;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * A member's profile, reached at /@handle.
 *
 * Anyone not blocked can open it and see the name card, so people can always find each other.
 * The bio and posts follow the member's profile level, and each post its own level.
 */
final class MemberProfile extends Component
{
    use SendsWarmThoughts;

    #[Locked]
    public string $handle;

    public string $kindWord = '';

    public int $limit = 0;

    public ?string $notice = null;

    /** Whether an administrator has the form for pausing or closing this account open. */
    public bool $restricting = false;

    public function mount(string $handle): void
    {
        $this->handle = $handle;
        $this->limit = $this->pageSize();

        // Keep the stored spelling, so /@ROWAN shows and acts on @rowan.
        $this->handle = $this->profiles()[1]->handle;
    }

    public function follow(CreateRelationship $create): void
    {
        [$viewer, $profile] = $this->others();
        abort_unless(Gate::allows('social-network.social-graph.follow', [$viewer, $profile]), 403);

        $create->follow($viewer, $profile);
    }

    public function unfollow(RemoveFollow $remove): void
    {
        [$viewer, $profile] = $this->others();

        $remove->handle($viewer, $profile);
    }

    public function addFriend(Friendships $friendships): void
    {
        $this->attempt(fn () => $friendships->request(...$this->others()));
    }

    public function acceptFriend(Friendships $friendships): void
    {
        $this->attempt(fn () => $friendships->accept(...$this->others()));
    }

    public function declineFriend(Friendships $friendships): void
    {
        $friendships->decline(...$this->others());
    }

    public function cancelRequest(Friendships $friendships): void
    {
        $friendships->cancel(...$this->others());
    }

    public function unfriend(Friendships $friendships): void
    {
        $friendships->unfriend(...$this->others());
    }

    public function addToCircle(Circle $circle): void
    {
        $this->attempt(fn () => $circle->add(...$this->others()));
    }

    public function removeFromCircle(Circle $circle): void
    {
        $circle->remove(...$this->others());
    }

    public function loadMore(): void
    {
        $this->limit += $this->pageSize();
    }

    public function react(string $postId, ?string $reaction, PostInteractions $interact): void
    {
        try {
            $interact->react($this->profiles()[0], $postId, $reaction);
        } catch (ModelNotFoundException) {
            abort(404);
        } catch (InvalidArgumentException) {
            // Refused; re-rendering shows the true state again.
        }
    }

    #[On('bu-restrict-open')]
    public function openRestrict(): void
    {
        abort_unless($this->canRestrict($this->profiles()[1]), 403);
        $this->restricting = true;
    }

    /** Once paused or closed this profile is gone for everyone else, so leave it. */
    #[On('bu-member-restricted')]
    public function restricted(): void
    {
        $this->redirectRoute('bu.people', navigate: true);
    }

    /** After a block from the "..." menu this profile is no longer visible, so leave it. */
    #[On('bu-safety-changed')]
    public function safetyChanged(): void
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());

        if (! app(Directory::class)->findable($viewer)->whereRaw('lower(handle) = ?', [mb_strtolower($this->handle)])->exists()) {
            $this->redirectRoute('bu.people', navigate: true);
        }
    }

    /** "Thinking of you", from their profile rather than a post. Once a day at most. */
    public function warmThought(WarmThoughts $warmThoughts): void
    {
        [$viewer, $profile] = $this->profiles();
        Gate::authorize('social-network.engagement.create', [$viewer]);

        try {
            $warmThoughts->send($viewer, $profile);
        } catch (InvalidArgumentException) {
            return;
        }

        $this->skipRender();
    }

    public function sendKindWord(KindWords $kindWords): void
    {
        [$viewer, $profile] = $this->profiles();
        Gate::authorize('social-network.engagement.create', [$viewer]);

        $this->kindWord = trim($this->kindWord);
        $this->validate(['kindWord' => ['required', 'string', 'max:'.$kindWords->maxLength()]], [
            'kindWord.required' => __('Write a few words first.'),
            'kindWord.max' => __('Kind words are short notes. Try keeping it under :max characters.', ['max' => $kindWords->maxLength()]),
        ]);

        try {
            $kindWords->send($viewer, $profile, $this->kindWord);
        } catch (InvalidArgumentException $exception) {
            $this->addError('kindWord', $exception->getMessage());

            return;
        }

        $this->reset('kindWord');
        $this->dispatch('bu-kind-word-sent');
    }

    public function render(Directory $directory, Friendships $friendships, Circle $circle, PrivacySettings $settings, MixedTimeline $timeline, KindWords $kindWords, ProfileAbout $about): View
    {
        [$viewer, $profile] = $this->profiles();
        $user = $profile->getRelation('user');
        $isOwn = $profile->is($viewer);
        $bio = is_string($profile->bio) ? trim($profile->bio) : '';
        $canSeeDetails = $directory->canSeeDetails($viewer, $profile);
        $posts = $canSeeDetails ? $timeline->byAuthor($viewer, $profile, $this->limit) : ['items' => collect(), 'hasMore' => false];
        $name = $user?->getAttribute('name') ?: $profile->handle;
        $canEncourage = ! $isOwn && $canSeeDetails && Gate::allows('social-network.engagement.create', [$viewer]);

        return view('bu::livewire.member-profile', [
            'name' => $name,
            'isNew' => ! $isOwn && $canSeeDetails && $directory->isNew($profile, now()->subDays((int) config('bu.welcome.window_days'))),
            'firstName' => strtok((string) $name, ' ') ?: $name,
            'handle' => $profile->handle,
            'profileId' => (string) $profile->getKey(),
            'bio' => $canSeeDetails && $bio !== '' ? $bio : null,
            'about' => $canSeeDetails ? $about->visibleTo($viewer, $profile) : [],
            'aboutLevels' => $isOwn ? $about->levels($profile) : [],
            'aboutQuestion' => $about->question(),
            'avatar' => Avatar::url($profile, $user),
            'cover' => $canSeeDetails ? ProfileCover::for($profile) : null,
            'level' => $settings->profileLevel($profile),
            'joined' => $canSeeDetails ? $profile->created_at : null,
            'isOwn' => $isOwn,
            'canSeeDetails' => $canSeeDetails,
            'canFollow' => ! $isOwn && Gate::allows('social-network.social-graph.follow', [$viewer, $profile]),
            'isFollowing' => ! $isOwn && $this->follows($viewer, $profile),
            'followsYou' => ! $isOwn && $this->follows($profile, $viewer),
            'canEncourage' => $canEncourage,
            'warmSentToday' => $canEncourage && WarmThought::query()->where([
                'sender_profile_id' => $viewer->getKey(),
                'recipient_profile_id' => $profile->getKey(),
                'subject_type' => null,
            ])->where('created_at', '>=', now()->subDay())->exists(),
            'kindWordMax' => $kindWords->maxLength(),
            'friendship' => $isOwn ? null : $friendships->status($viewer, $profile),
            'inCircle' => ! $isOwn && $circle->includes($viewer, $profile),
            'circleFull' => $circle->count($viewer) >= Circle::limit(),
            'posts' => $posts['items'],
            'hasMore' => $posts['hasMore'],
            'canReact' => Gate::allows('social-network.engagement.create', [$viewer]),
            'messageUrl' => ! $isOwn && Route::has('bu.messages.new.to') && app(Messenger::class)->canMessage($viewer, $profile)
                ? route('bu.messages.new.to', ['handle' => $profile->handle])
                : null,
            'canRestrict' => $this->canRestrict($profile),
            'editUrl' => $isOwn ? Navigation::settingsUrl() : null,
            'privacyUrl' => $isOwn && Route::has('bu.privacy') ? route('bu.privacy') : null,
        ])->layout('bu::layouts.app', ['title' => $user?->getAttribute('name') ?: '@'.$profile->handle]);
    }

    /** Only administrators, and never on another administrator or themselves. */
    private function canRestrict(Profile $profile): bool
    {
        return Moderators::allows(auth()->user()) && ! Moderators::allows($profile->user);
    }

    /** @return array{Profile, Profile} */
    private function profiles(): array
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());
        $profile = app(Directory::class)->findable($viewer)
            ->with('user')
            ->whereRaw('lower(handle) = ?', [mb_strtolower($this->handle)])
            ->first();

        abort_if($profile === null, 404);

        return [$viewer, $profile];
    }

    /** @return array{Profile, Profile} the viewer and someone else */
    private function others(): array
    {
        [$viewer, $profile] = $this->profiles();
        abort_if($profile->is($viewer), 403);

        return [$viewer, $profile];
    }

    private function attempt(callable $action): void
    {
        $this->notice = null;

        try {
            $action();
        } catch (PrivacyRefused $refused) {
            $this->notice = $refused->getMessage();
        }
    }

    private function follows(Profile $source, Profile $target): bool
    {
        return Relationship::query()->where([
            'source_profile_id' => $source->getKey(),
            'target_profile_id' => $target->getKey(),
            'relationship_type' => 'follow',
            'status' => 'accepted',
        ])->exists();
    }

    private function pageSize(): int
    {
        return max(1, (int) config('bu.feed.page_size', 20));
    }
}

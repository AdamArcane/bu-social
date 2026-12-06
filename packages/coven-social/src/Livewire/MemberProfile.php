<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use Coven\Social\Feed\MixedTimeline;
use Coven\Social\Feed\PostInteractions;
use Coven\Social\Messaging\Messenger;
use Coven\Social\Privacy\Circle;
use Coven\Social\Privacy\Directory;
use Coven\Social\Privacy\Friendships;
use Coven\Social\Privacy\PrivacyRefused;
use Coven\Social\Privacy\PrivacySettings;
use Coven\Social\Support\Avatar;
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
use Livewire\Component;

/**
 * A member's profile, reached at /@handle.
 *
 * Anyone not blocked can open it and see the name card, so people can always find each other.
 * The bio and posts follow the member's profile level, and each post its own level.
 */
final class MemberProfile extends Component
{
    #[Locked]
    public string $handle;

    public int $limit = 0;

    public ?string $notice = null;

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

    public function toggleLike(string $postId, bool $like, PostInteractions $interact): void
    {
        try {
            $interact->like($this->profiles()[0], $postId, $like);
        } catch (ModelNotFoundException) {
            abort(404);
        } catch (InvalidArgumentException) {
            // Refused; re-rendering shows the true state again.
        }
    }

    public function render(Directory $directory, Friendships $friendships, Circle $circle, PrivacySettings $settings, MixedTimeline $timeline): View
    {
        [$viewer, $profile] = $this->profiles();
        $user = $profile->getRelation('user');
        $isOwn = $profile->is($viewer);
        $bio = is_string($profile->bio) ? trim($profile->bio) : '';
        $canSeeDetails = $directory->canSeeDetails($viewer, $profile);
        $posts = $canSeeDetails ? $timeline->byAuthor($viewer, $profile, $this->limit) : ['items' => collect(), 'hasMore' => false];
        $name = $user?->getAttribute('name') ?: $profile->handle;

        return view('coven::livewire.member-profile', [
            'name' => $name,
            'firstName' => strtok((string) $name, ' ') ?: $name,
            'handle' => $profile->handle,
            'bio' => $canSeeDetails && $bio !== '' ? $bio : null,
            'avatar' => Avatar::url($profile, $user),
            'level' => $settings->profileLevel($profile),
            'joined' => $canSeeDetails ? $profile->created_at : null,
            'isOwn' => $isOwn,
            'canSeeDetails' => $canSeeDetails,
            'canFollow' => ! $isOwn && Gate::allows('social-network.social-graph.follow', [$viewer, $profile]),
            'isFollowing' => ! $isOwn && $this->follows($viewer, $profile),
            'followsYou' => ! $isOwn && $this->follows($profile, $viewer),
            'friendship' => $isOwn ? null : $friendships->status($viewer, $profile),
            'inCircle' => ! $isOwn && $circle->includes($viewer, $profile),
            'circleFull' => $circle->count($viewer) >= Circle::limit(),
            'posts' => $posts['items'],
            'hasMore' => $posts['hasMore'],
            'canLike' => Gate::allows('social-network.engagement.create', [$viewer]),
            'messageUrl' => ! $isOwn && Route::has('coven.messages.new.to') && app(Messenger::class)->canMessage($viewer, $profile)
                ? route('coven.messages.new.to', ['handle' => $profile->handle])
                : null,
            'editUrl' => $isOwn && Route::has('filament.app.pages.edit-profile') ? route('filament.app.pages.edit-profile') : null,
            'privacyUrl' => $isOwn && Route::has('coven.privacy') ? route('coven.privacy') : null,
        ])->layout('coven::layouts.app', ['title' => $user?->getAttribute('name') ?: '@'.$profile->handle]);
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
        return max(1, (int) config('coven.feed.page_size', 20));
    }
}

<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\MemberProfileAccess;
use Coven\Social\Messaging\Messenger;
use Coven\Social\Support\Avatar;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Actions\RemoveFollow;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * A member's profile, reached at /@handle. Visibility, blocks and the follow rules
 * are the ones the community pages already use.
 */
final class MemberProfile extends Component
{
    #[Locked]
    public string $handle;

    public function mount(string $handle): void
    {
        $this->handle = $handle;

        // Keep the stored spelling, so /@ROWAN shows and acts on @rowan.
        $this->handle = $this->profiles()[1]->handle;
    }

    public function follow(CreateRelationship $create): void
    {
        [$viewer, $profile] = $this->profiles();
        abort_if($profile->is($viewer), 403);
        abort_unless(Gate::allows('social-network.social-graph.follow', [$viewer, $profile]), 403);

        $create->follow($viewer, $profile);
    }

    public function unfollow(RemoveFollow $remove): void
    {
        [$viewer, $profile] = $this->profiles();
        $remove->handle($viewer, $profile);

        // A followers-only profile is no longer visible once you stop following.
        if ($profile->visibility === 'followers') {
            $this->redirectRoute('coven.people', navigate: true);
        }
    }

    /** After a block from the "..." menu this profile is no longer visible, so leave it. */
    #[On('coven-safety-changed')]
    public function safetyChanged(): void
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());

        if (! MemberProfileAccess::visibleProfiles($viewer)->whereRaw('lower(handle) = ?', [mb_strtolower($this->handle)])->exists()) {
            $this->redirectRoute('coven.people', navigate: true);
        }
    }

    public function render(): View
    {
        [$viewer, $profile] = $this->profiles();
        $user = $profile->getRelation('user');
        $isOwn = $profile->is($viewer);
        $bio = is_string($profile->bio) ? trim($profile->bio) : '';

        return view('coven::livewire.member-profile', [
            'name' => $user?->getAttribute('name') ?: $profile->handle,
            'handle' => $profile->handle,
            'profileId' => (string) $profile->getKey(),
            'bio' => $bio !== '' ? $bio : null,
            'avatar' => Avatar::url($profile, $user),
            'visibility' => $profile->visibility,
            'joined' => $profile->created_at,
            'isOwn' => $isOwn,
            'canFollow' => ! $isOwn && Gate::allows('social-network.social-graph.follow', [$viewer, $profile]),
            'isFollowing' => ! $isOwn && $this->follows($viewer, $profile),
            'followsYou' => ! $isOwn && $this->follows($profile, $viewer),
            'messageUrl' => ! $isOwn && Route::has('coven.messages.new.to') && app(Messenger::class)->canMessage($viewer, $profile)
                ? route('coven.messages.new.to', ['handle' => $profile->handle])
                : null,
            'editUrl' => $isOwn && Route::has('filament.app.pages.edit-profile') ? route('filament.app.pages.edit-profile') : null,
        ])->layout('coven::layouts.app', ['title' => $user?->getAttribute('name') ?: '@'.$profile->handle]);
    }

    /** @return array{Profile, Profile} */
    private function profiles(): array
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());
        $profile = MemberProfileAccess::visibleProfiles($viewer)
            ->with('user')
            ->whereRaw('lower(handle) = ?', [mb_strtolower($this->handle)])
            ->first();

        abort_if($profile === null, 404);

        return [$viewer, $profile];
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
}

<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\MemberProfileAccess;
use Coven\Social\Encouragement\KindWords;
use Coven\Social\Encouragement\Models\WarmThought;
use Coven\Social\Encouragement\WarmThoughts;
use Coven\Social\Messaging\Messenger;
use Coven\Social\Support\Avatar;
use Illuminate\Contracts\View\View;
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
 * A member's profile, reached at /@handle. Visibility, blocks and the follow rules
 * are the ones the community pages already use.
 */
final class MemberProfile extends Component
{
    #[Locked]
    public string $handle;

    public string $kindWord = '';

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

    /** "Thinking of you", from their profile. Once a day at most. */
    public function thinkingOfYou(WarmThoughts $warmThoughts): void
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
        $this->dispatch('coven-kind-word-sent');
    }

    public function render(KindWords $kindWords): View
    {
        [$viewer, $profile] = $this->profiles();
        $user = $profile->getRelation('user');
        $isOwn = $profile->is($viewer);
        $bio = is_string($profile->bio) ? trim($profile->bio) : '';
        $canEncourage = ! $isOwn && Gate::allows('social-network.engagement.create', [$viewer]);

        return view('coven::livewire.member-profile', [
            'name' => $user?->getAttribute('name') ?: $profile->handle,
            'handle' => $profile->handle,
            'bio' => $bio !== '' ? $bio : null,
            'avatar' => Avatar::url($profile, $user),
            'visibility' => $profile->visibility,
            'joined' => $profile->created_at,
            'isOwn' => $isOwn,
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

<?php

declare(strict_types=1);

namespace Coven\Social\Livewire;

use App\Support\MemberProfileAccess;
use Coven\Social\Encouragement\People;
use Coven\Social\Invites\InviteJoin;
use Coven\Social\Invites\Invites;
use Coven\Social\Support\Avatar;
use Coven\Social\Support\GroupStyle;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Component;

/**
 * /invite: the member's own invite link, ready to share or copy, a link for each of their
 * groups, and the people who joined through them. No counts, no goals, no rewards.
 */
final class InviteFriends extends Component
{
    /** Set after the member replaces their links, so the page can say the old ones stopped. */
    public bool $renewed = false;

    public function renew(Invites $invites): void
    {
        $this->resetErrorBag();

        if (! $invites->renew($this->viewer())) {
            $this->addError('renew', __('You have made new links a few times just now. Please try again a little later.'));

            return;
        }

        $this->renewed = true;
    }

    public function render(Invites $invites): View
    {
        $viewer = $this->viewer();
        $name = People::name($viewer);
        $brand = (string) config('coven.brand.name');
        $tagline = rtrim((string) config('coven.brand.tagline'), '.');
        $place = $tagline !== '' ? $brand.', '.Str::lcfirst($tagline) : $brand;

        $groups = $invites->groupsFor($viewer)->map(fn (Community $group): array => [
            'slug' => (string) $group->getAttribute('slug'),
            'name' => (string) $group->getAttribute('name'),
            'style' => GroupStyle::for((string) $group->getAttribute('slug'), $group->getAttribute('icon_path')),
            'url' => $invites->url($invites->link($viewer, $group)),
            'text' => __(':name invited you to join them in :group on :place.', ['name' => $name, 'group' => $group->getAttribute('name'), 'place' => $place]),
        ])->values();

        $joined = $invites->joinedThrough($viewer);
        $viewable = MemberProfileAccess::visibleProfiles($viewer)->whereKey($joined->pluck('profile_id')->all())->pluck('id')->map(fn (mixed $id): string => (string) $id)->all();

        return view('coven::livewire.invite-friends', [
            'personal' => [
                'url' => $invites->url($invites->link($viewer)),
                'text' => __(':name invited you to :place.', ['name' => $name, 'place' => $place]),
                'title' => __('Join me on :brand', ['brand' => $brand]),
            ],
            'groups' => $groups,
            'joined' => $joined->map(fn (InviteJoin $join): array => [
                'profile' => $join->profile,
                'viewable' => in_array((string) $join->profile_id, $viewable, true),
                'group' => $join->community?->getAttribute('name'),
                'time' => $join->created_at,
            ]),
            'brand' => $brand,
            'viewerProfile' => $viewer,
            'viewerAvatar' => Avatar::url($viewer, auth()->user()),
        ])->layout('coven::layouts.app', ['title' => __('Invite friends')]);
    }

    private function viewer(): Profile
    {
        return app(GetProfile::class)->forUser((int) auth()->id());
    }
}

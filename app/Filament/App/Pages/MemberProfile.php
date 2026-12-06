<?php

namespace App\Filament\App\Pages;

use App\Support\MemberProfileAccess;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Actions\RemoveFollow;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Attributes\Locked;

final class MemberProfile extends Page
{
    protected static ?string $title = 'Member Profile';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.app.pages.member-profile';

    #[Locked]
    public string $profileId;

    public static function getRoutePath(Panel $panel): string
    {
        return '/members/{profileId}';
    }

    public function getHeading(): ?string
    {
        return null;
    }

    public function mount(string $profileId): void
    {
        abort_unless(Str::isUuid($profileId), 404);

        $this->profileId = $profileId;

        // Profiles now live in the Coven shell at /@handle; old links keep working.
        [, $profile] = $this->profiles();
        $this->redirectRoute('coven.profile', ['handle' => $profile->handle]);
    }

    public function follow(CreateRelationship $create): void
    {
        [$viewer, $profile] = $this->profiles();
        abort_if($profile->is($viewer), 403);

        $create->follow($viewer, $profile);
    }

    public function unfollow(RemoveFollow $remove): void
    {
        [$viewer, $profile] = $this->profiles();
        $remove->handle($viewer, $profile);

        if ($profile->visibility === 'followers') {
            $this->redirectRoute('filament.app.pages.member-search');
        }
    }

    protected function getViewData(): array
    {
        [$viewer, $profile] = $this->profiles();
        $isOwnProfile = $profile->is($viewer);

        return [
            'profile' => $profile,
            'isOwnProfile' => $isOwnProfile,
            'canFollow' => ! $isOwnProfile && Gate::allows('social-network.social-graph.follow', [$viewer, $profile]),
            'isFollowing' => ! $isOwnProfile && Relationship::query()->where([
                'source_profile_id' => $viewer->getKey(),
                'target_profile_id' => $profile->getKey(),
                'relationship_type' => 'follow',
                'status' => 'accepted',
            ])->exists(),
        ];
    }

    /** @return array{Profile, Profile} */
    private function profiles(): array
    {
        abort_unless(auth()->check(), 403);
        $viewer = app(GetProfile::class)->forUser(auth()->id());
        $profile = MemberProfileAccess::visibleProfiles($viewer)->with('user')->findOrFail($this->profileId);

        return [$viewer, $profile];
    }
}

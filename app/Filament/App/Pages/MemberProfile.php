<?php

namespace App\Filament\App\Pages;

use App\Support\MemberProfileAccess;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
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

    public function mount(string $profileId): void
    {
        abort_unless(Str::isUuid($profileId), 404);

        $this->profileId = $profileId;
    }

    protected function getViewData(): array
    {
        abort_unless(auth()->check(), 403);
        $viewer = app(GetProfile::class)->forUser(auth()->id());
        $profile = MemberProfileAccess::visibleProfiles($viewer)->with('user')->findOrFail($this->profileId);

        return ['profile' => $profile, 'isOwnProfile' => $profile->is($viewer)];
    }
}

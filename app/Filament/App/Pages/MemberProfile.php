<?php

namespace App\Filament\App\Pages;

use App\Support\MemberProfileAccess;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;

/**
 * Profiles live in the Coven shell at /@handle. This page only keeps old /app/members/{id}
 * links working: it checks the viewer may see the profile, then redirects.
 */
final class MemberProfile extends Page
{
    protected static ?string $title = 'Member Profile';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.app.pages.redirecting';

    public static function getRoutePath(Panel $panel): string
    {
        return '/members/{profileId}';
    }

    public function mount(string $profileId): void
    {
        abort_unless(Str::isUuid($profileId), 404);
        abort_unless(auth()->check(), 403);

        $viewer = app(GetProfile::class)->forUser(auth()->id());
        $profile = MemberProfileAccess::visibleProfiles($viewer)->findOrFail($profileId);

        $this->redirectRoute('coven.profile', ['handle' => $profile->getAttribute('handle')]);
    }
}

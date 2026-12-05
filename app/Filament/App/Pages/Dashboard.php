<?php

namespace App\Filament\App\Pages;

use App\Models\GroupDiscussion;
use App\Support\MemberProfileAccess;
use App\Support\StarterGroupAccess;
use Filament\Pages\Dashboard as BaseDashboard;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Livewire\WithPagination;

final class Dashboard extends BaseDashboard
{
    use WithPagination;

    protected static ?string $title = 'Home Feed';

    protected static ?string $slug = 'home-feed';

    protected string $view = 'filament.app.pages.home-feed';

    public function getHeading(): ?string
    {
        return null;
    }

    protected function getViewData(): array
    {
        abort_unless(auth()->check(), 403);

        $profile = app(GetProfile::class)->forUser(auth()->id());
        $memberships = StarterGroupAccess::memberships($profile)->where('status', 'active');
        $groups = StarterGroupAccess::groups()->whereIn('id', $memberships->select('community_id'));
        $posts = StarterGroupAccess::visibleAuthors(
            GroupDiscussion::query()->whereIn('community_id', (clone $groups)->select('id')),
            $profile,
        )->with(['community', 'profile.user'])
            ->latest('created_at')
            ->latest('id')
            ->simplePaginate(15);

        $viewableAuthors = MemberProfileAccess::visibleProfiles($profile)
            ->whereKey($posts->getCollection()->pluck('profile_id')->unique()->all())
            ->pluck('id', 'id');

        return [
            'posts' => $posts,
            'viewableAuthors' => $viewableAuthors,
            'joinedGroups' => $groups->orderBy('name')->get(['id', 'slug', 'name']),
            'suggestedGroups' => StarterGroupAccess::groups()
                ->whereNotIn('id', (clone $memberships)->select('community_id'))
                ->orderBy('name')
                ->limit(3)
                ->get(['slug', 'name', 'description']),
        ];
    }
}

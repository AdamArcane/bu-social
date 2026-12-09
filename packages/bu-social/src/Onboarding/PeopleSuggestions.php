<?php

declare(strict_types=1);

namespace bu\Social\Onboarding;

use App\Support\MemberProfileAccess;
use bu\Social\Privacy\Directory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

/**
 * People a member might like to follow: active, public, onboarded members they have not
 * blocked (or been blocked by), who have not limited search to a circle the viewer is outside of,
 * and who the viewer does not already follow or have a friend request from. Members who share the most
 * groups come first, then the newest arrivals, who are the ones most hoping to be found.
 *
 * Upstream's SuggestProfiles applies the same filters but returns them unordered, and
 * checks only one of the two block tables, so bu ranks its own.
 */
final class PeopleSuggestions
{
    public function __construct(private readonly Directory $directory) {}

    /** @return Collection<int, Profile> */
    public function for(Profile $viewer, int $limit): Collection
    {
        $profiles = (new Profile())->getTable();
        $memberships = (new Membership())->getTable();
        $relationships = (new Relationship())->getTable();

        $viewerGroups = DB::table($memberships)
            ->where('profile_id', $viewer->getKey())
            ->where('status', 'active')
            ->select('community_id');

        $query = $this->directory->discoverable($viewer)
            ->whereKeyNot($viewer->getKey())
            ->where($profiles.'.lifecycle_state', 'active')
            ->where($profiles.'.visibility', 'public')
            ->whereHas('user', fn (Builder $user) => $user->whereNotNull('onboarding_completed_at'))
            ->whereNotExists(fn ($follows) => $follows->selectRaw('1')->from($relationships)
                ->where('source_profile_id', $viewer->getKey())
                ->whereColumn('target_profile_id', $profiles.'.id')
                ->whereIn('relationship_type', ['follow', 'friend'])
                ->whereIn('status', ['pending', 'accepted']))
            ->whereNotExists(fn ($asked) => $asked->selectRaw('1')->from($relationships)
                ->whereColumn('source_profile_id', $profiles.'.id')
                ->where('target_profile_id', $viewer->getKey())
                ->where('relationship_type', 'friend')
                ->whereIn('status', ['pending', 'accepted']))
            ->select($profiles.'.*')
            ->selectSub(
                DB::table($memberships.' as shared')
                    ->selectRaw('count(*)')
                    ->whereColumn('shared.profile_id', $profiles.'.id')
                    ->where('shared.status', 'active')
                    ->whereIn('shared.community_id', $viewerGroups),
                'shared_groups',
            )
            ->with('user')
            ->orderByDesc('shared_groups')
            ->orderByDesc($profiles.'.created_at')
            ->limit(max(1, min($limit, 24)));

        MemberProfileAccess::withoutBlocks($query, $viewer);

        return $query->get();
    }
}

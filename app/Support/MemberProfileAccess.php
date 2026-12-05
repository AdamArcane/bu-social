<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

final class MemberProfileAccess
{
    /** @param Builder<Profile> $profiles */
    public static function withoutBlocks(Builder $profiles, Profile $viewer): void
    {
        $profiles->whereDoesntHave('blockedProfiles', fn (Builder $blocked) => $blocked->whereKey($viewer->getKey()))
            ->whereDoesntHave('blockedByProfiles', fn (Builder $blocked) => $blocked->whereKey($viewer->getKey()))
            ->whereNotIn('social_profiles.id', Block::query()->where('source_profile_id', $viewer->getKey())->select('target_profile_id'))
            ->whereNotIn('social_profiles.id', Block::query()->where('target_profile_id', $viewer->getKey())->select('source_profile_id'));
    }

    /** @return Builder<Profile> */
    public static function visibleProfiles(Profile $viewer): Builder
    {
        $profiles = Profile::query();
        self::withoutBlocks($profiles, $viewer);

        return $profiles->where(function (Builder $profiles) use ($viewer): void {
            $profiles->whereKey($viewer->getKey())
                ->orWhere(function (Builder $profiles) use ($viewer): void {
                    $follows = Relationship::query()->where('source_profile_id', $viewer->getKey())
                        ->where('relationship_type', 'follow')->where('status', 'accepted');

                    $profiles->where('lifecycle_state', 'active')->where(function (Builder $profiles) use ($follows): void {
                        $profiles->where('visibility', 'public')
                            ->orWhere(fn (Builder $profiles) => $profiles->where('visibility', 'followers')
                                ->whereIn('id', $follows->select('target_profile_id')));
                    });
                });
        });
    }
}

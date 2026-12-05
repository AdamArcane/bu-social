<?php

namespace App\Support;

use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use Illuminate\Database\Eloquent\Builder;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Models\Profile;

final class StarterGroupAccess
{
    /** @return Builder<Community> */
    public static function groups(): Builder
    {
        return Community::query()->where('visibility', 'public')->whereIn('slug', array_keys(config('starter-groups')));
    }

    /** @return Builder<Membership> */
    public static function memberships(Profile $profile): Builder
    {
        return Membership::query()->where('profile_id', $profile->getKey());
    }

    /**
     * @template T of GroupDiscussion|StarterGroupReply
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    public static function visibleAuthors(Builder $query, Profile $profile): Builder
    {
        return $query->whereHas('profile', function (Builder $author) use ($profile): void {
            $author->whereDoesntHave('blockedProfiles', fn (Builder $blocked) => $blocked->whereKey($profile->getKey()))
                ->whereDoesntHave('blockedByProfiles', fn (Builder $blocked) => $blocked->whereKey($profile->getKey()));
        });
    }
}

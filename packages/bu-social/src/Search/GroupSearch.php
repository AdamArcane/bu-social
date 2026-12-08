<?php

declare(strict_types=1);

namespace bu\Social\Search;

use App\Support\StarterGroupAccess;
use bu\Social\Safety\Moderators;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Find groups by name. A private group, or a public group its moderators have unlisted, is only
 * found by its active members and by site administrators, so a search can never confirm that such
 * a group exists.
 */
final readonly class GroupSearch
{
    /** @return Collection<int, Community> */
    public function find(Profile $viewer, ?Authenticatable $user, string $term, int $limit): Collection
    {
        $pattern = '%'.strtr(Str::lower($term), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return StarterGroupAccess::groups()
            ->whereRaw("lower(name) like ? escape '!'", [$pattern])
            ->when(! Moderators::allows($user), fn (Builder $groups) => $groups->where(fn (Builder $visible) => $visible
                ->where(fn (Builder $listed) => $listed->where('visibility', 'public')->where('listed_in_search', true))
                ->orWhereIn('id', Membership::query()->where('profile_id', $viewer->getKey())->where('status', 'active')->select('community_id'))))
            ->orderBy('name')->limit($limit)->get();
    }
}

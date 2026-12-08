<?php

declare(strict_types=1);

namespace bu\Social\Privacy;

use App\Models\User;
use bu\Social\Safety\Mutes;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Who a viewer can find, and how much of them they see.
 *
 * Everyone not blocked is findable by name and handle, whatever their profile level: otherwise a
 * member with a Friends-only profile could never be found, so could never make a friend. The
 * profile level decides the rest (bio, posts), through canSeeDetails().
 */
final readonly class Directory
{
    public const MAX_QUERY_LENGTH = 100;

    public function __construct(private Closeness $closeness, private PrivacySettings $settings, private Mutes $mutes) {}

    /** @return Builder<Profile> */
    public function findable(Profile $viewer): Builder
    {
        return Profile::query()->where(fn (Builder $profiles) => $profiles
            ->whereKey($viewer->getKey())
            ->orWhere(fn (Builder $others) => $others
                ->where('lifecycle_state', 'active')
                ->whereNotIn('social_profiles.id', $this->closeness->blockedIds((string) $viewer->getKey()))));
    }

    /**
     * Members onboarded since the given time, newest first, who this viewer may be shown: findable,
     * not the viewer, not muted by them, and not hiding from search from the viewer's level.
     *
     * @return Collection<int, Profile>
     */
    public function newMembers(Profile $viewer, CarbonInterface $since, int $limit): Collection
    {
        return $this->discoverable($viewer)
            ->whereKeyNot($viewer->getKey())
            ->whereNotIn('social_profiles.id', $this->mutes->profileIds($viewer))
            ->whereHas('user', fn (Builder $users) => $users->where('onboarding_completed_at', '>=', $since))
            ->with('user')
            ->orderByDesc(User::query()->select('onboarding_completed_at')->whereColumn('users.id', 'social_profiles.user_id'))
            ->limit($limit)
            ->get();
    }

    /** Whether this member finished the welcome flow since the given time. */
    public function isNew(Profile $profile, CarbonInterface $since): bool
    {
        $joined = $profile->getRelation('user')?->getAttribute('onboarding_completed_at');

        return $joined !== null && $joined >= $since;
    }

    public function canSeeDetails(Profile $viewer, Profile $profile): bool
    {
        return $this->closeness->allows((string) $viewer->getKey(), (string) $profile->getKey(), $this->settings->profileLevel($profile));
    }

    public static function isTooLong(string $query): bool
    {
        return Str::length(self::term($query)) > self::MAX_QUERY_LENGTH;
    }

    /**
     * Search by display name or handle. A leading "@" searches handles only. A member who has
     * limited who can find them in search only appears for viewers at that level or closer.
     *
     * @return Paginator<int, Profile>|null null when there is nothing to search for
     */
    public function search(Profile $viewer, string $query, int $perPage = 15): ?Paginator
    {
        $query = trim($query);
        $term = self::term($query);

        if ($term === '' || self::isTooLong($query)) {
            return null;
        }

        $handleOnly = str_starts_with($query, '@');
        $pattern = '%'.strtr(Str::lower($term), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return $this->discoverable($viewer)
            ->where(function (Builder $profiles) use ($pattern, $handleOnly): void {
                $profiles->whereRaw("lower(handle) like ? escape '!'", [$pattern]);

                if (! $handleOnly) {
                    $profiles->orWhereHas('user', fn (Builder $users) => $users->whereRaw("lower(name) like ? escape '!'", [$pattern]));
                }
            })
            ->with('user')->orderBy('handle')->simplePaginate($perPage);
    }

    /** @return Builder<Profile> findable members, minus those hiding from search at this viewer's level */
    private function discoverable(Profile $viewer): Builder
    {
        return $this->findable($viewer)
            ->leftJoin('BU_privacy_settings as search_settings', 'search_settings.profile_id', '=', 'social_profiles.id')
            ->select('social_profiles.*')
            ->where(fn (Builder $visible) => $visible->whereNull('search_settings.search_level')
                ->orWhere(fn (Builder $limited) => $this->closeness->constrain($limited, (string) $viewer->getKey(), 'social_profiles.id', 'search_settings.search_level')));
    }

    private static function term(string $query): string
    {
        $query = trim($query);

        return str_starts_with($query, '@') ? substr($query, 1) : $query;
    }
}

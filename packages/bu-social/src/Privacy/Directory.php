<?php

declare(strict_types=1);

namespace bu\Social\Privacy;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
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

    public function __construct(private Closeness $closeness, private PrivacySettings $settings) {}

    /** @return Builder<Profile> */
    public function findable(Profile $viewer): Builder
    {
        return Profile::query()->where(fn (Builder $profiles) => $profiles
            ->whereKey($viewer->getKey())
            ->orWhere(fn (Builder $others) => $others
                ->where('lifecycle_state', 'active')
                ->whereNotIn('social_profiles.id', $this->closeness->blockedIds((string) $viewer->getKey()))));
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

        $viewerId = (string) $viewer->getKey();

        return $this->findable($viewer)
            ->leftJoin('BU_privacy_settings as search_settings', 'search_settings.profile_id', '=', 'social_profiles.id')
            ->select('social_profiles.*')
            ->where(fn (Builder $visible) => $visible->whereNull('search_settings.search_level')
                ->orWhere(fn (Builder $limited) => $this->closeness->constrain($limited, $viewerId, 'social_profiles.id', 'search_settings.search_level')))
            ->where(function (Builder $profiles) use ($pattern, $handleOnly): void {
                $profiles->whereRaw("lower(handle) like ? escape '!'", [$pattern]);

                if (! $handleOnly) {
                    $profiles->orWhereHas('user', fn (Builder $users) => $users->whereRaw("lower(name) like ? escape '!'", [$pattern]));
                }
            })
            ->with('user')->orderBy('handle')->simplePaginate($perPage);
    }

    private static function term(string $query): string
    {
        $query = trim($query);

        return str_starts_with($query, '@') ? substr($query, 1) : $query;
    }
}

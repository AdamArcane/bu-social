<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * Member search by display name or handle, limited to the profiles the viewer may see.
 * A leading "@" searches handles only.
 */
final class MemberDirectory
{
    public const MAX_LENGTH = 100;

    public static function isTooLong(string $query): bool
    {
        return Str::length(self::term($query)) > self::MAX_LENGTH;
    }

    /** @return Paginator<int, Profile>|null null when there is nothing to search for */
    public static function search(Profile $viewer, string $query, int $perPage = 15, string $pageName = 'page'): ?Paginator
    {
        $query = trim($query);
        $handleOnly = str_starts_with($query, '@');
        $term = self::term($query);

        if ($term === '' || self::isTooLong($query)) {
            return null;
        }

        $pattern = '%'.strtr(Str::lower($term), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return MemberProfileAccess::visibleProfiles($viewer)
            ->where(function (Builder $profiles) use ($pattern, $handleOnly): void {
                $profiles->whereRaw("lower(handle) like ? escape '!'", [$pattern]);

                if (! $handleOnly) {
                    $profiles->orWhereHas('user', fn (Builder $users) => $users->whereRaw("lower(name) like ? escape '!'", [$pattern]));
                }
            })
            ->with('user')->orderBy('handle')->simplePaginate($perPage, pageName: $pageName);
    }

    private static function term(string $query): string
    {
        $query = trim($query);

        return str_starts_with($query, '@') ? substr($query, 1) : $query;
    }
}

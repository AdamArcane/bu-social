<?php

declare(strict_types=1);

namespace Coven\Social\Encouragement;

use Liberu\SocialNetwork\Profiles\Models\Profile;

/** How a person is named in gentle copy: their name, or their handle when they have none. */
final class People
{
    public static function name(?Profile $profile): string
    {
        if ($profile === null) {
            return __('Someone');
        }

        $user = $profile->relationLoaded('user') ? $profile->getRelation('user') : $profile->user;
        $name = trim((string) $user?->getAttribute('name'));

        return $name !== '' ? $name : '@'.$profile->handle;
    }

    /**
     * "Ana", "Ana and Ben", "Ana, Ben and Cara". Past four names it says "and others", never a number.
     *
     * @param  list<string>  $names
     */
    public static function sentence(array $names): string
    {
        $names = array_values($names);

        return match (true) {
            $names === [] => '',
            count($names) === 1 => $names[0],
            count($names) <= 4 => __(':names and :last', ['names' => implode(', ', array_slice($names, 0, -1)), 'last' => $names[count($names) - 1]]),
            default => __(':names and others', ['names' => implode(', ', array_slice($names, 0, 3))]),
        };
    }
}

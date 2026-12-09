<?php

declare(strict_types=1);

namespace bu\Social\Profile;

use bu\Social\Privacy\Level;

/**
 * The optional details a member can share about themselves. Each is shared at its own level,
 * starting from the default here: the personal ones start narrower than the profile itself.
 */
enum AboutField: string
{
    case Pronouns = 'pronouns';
    case Reason = 'reason';
    case Seeking = 'seeking';
    case Location = 'location';
    case Interests = 'interests';
    case SayHi = 'sayHi';

    public function label(): string
    {
        return match ($this) {
            self::Pronouns => __('Pronouns'),
            self::Reason => __('What brings you here'),
            self::Seeking => __('Looking for'),
            self::Location => __('Where you are'),
            self::Interests => __('Interests'),
            self::SayHi => __('Say hi'),
        };
    }

    public function defaultLevel(): Level
    {
        return match ($this) {
            self::Seeking, self::Location => Level::Friends,
            self::Pronouns, self::Reason, self::Interests, self::SayHi => Level::FriendsOfFriends,
        };
    }
}

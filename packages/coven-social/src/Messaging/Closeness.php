<?php

declare(strict_types=1);

namespace Coven\Social\Messaging;

use Coven\Social\Privacy\Closeness as Privacy;
use Coven\Social\Privacy\Level;

/**
 * Message settings use the app-wide privacy levels. This keeps messaging's own tier names (they
 * are the columns of coven_message_preferences) and reads each tier from the shared rule in
 * Coven\Social\Privacy\Closeness, from the recipient's side:
 *
 * - circle: the recipient put the sender in their Circle
 * - friends: they are friends (an accepted friend request)
 * - friends of friends: a friend of one of the recipient's friends
 * - others: everyone else. Blocks are refused before this is asked (MessageGuard).
 */
final readonly class Closeness
{
    public const FRIENDS = 'friends';

    public const CIRCLE = 'circle';

    public const FRIENDS_OF_FRIENDS = 'friends_of_friends';

    public const OTHERS = 'others';

    public const TIERS = [self::CIRCLE, self::FRIENDS, self::FRIENDS_OF_FRIENDS, self::OTHERS];

    public function __construct(private Privacy $privacy) {}

    public function of(string $owner, string $candidate): string
    {
        return $this->among($owner, [$candidate])[$candidate] ?? self::OTHERS;
    }

    /**
     * @param  list<string>  $candidates
     * @return array<string, string> tier per candidate id
     */
    public function among(string $owner, array $candidates): array
    {
        $tiers = [];
        $levels = $this->privacy->levelsOf(array_values(array_diff($candidates, [$owner])), $owner);

        foreach ($levels as $candidate => $level) {
            $tiers[(string) $candidate] = match ($level) {
                Level::Circle => self::CIRCLE,
                Level::Friends => self::FRIENDS,
                Level::FriendsOfFriends => self::FRIENDS_OF_FRIENDS,
                default => self::OTHERS,
            };
        }

        return $tiers;
    }
}

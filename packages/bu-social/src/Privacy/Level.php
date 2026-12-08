<?php

declare(strict_types=1);

namespace bu\Social\Privacy;

/**
 * Who something is shared with, closest first. Every privacy choice in bu is one of these,
 * and each means "this level and everyone closer": a Friends post is also visible to your Circle.
 *
 * The values are what the upstream columns store. `public` and `private` keep their upstream
 * spelling, so module code that predates these levels still reads them correctly, and treats
 * the new values as hidden rather than open.
 */
enum Level: string
{
    case OnlyMe = 'private';
    case Circle = 'circle';
    case Friends = 'friends';
    case FriendsOfFriends = 'friends_friends';
    case Everyone = 'public';

    /** Closeness rank: a viewer at rank r sees anything shared at rank r or wider. */
    public function rank(): int
    {
        return match ($this) {
            self::OnlyMe => 0,
            self::Circle => 1,
            self::Friends => 2,
            self::FriendsOfFriends => 3,
            self::Everyone => 4,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::OnlyMe => __('Only me'),
            self::Circle => __('Circle'),
            self::Friends => __('Friends'),
            self::FriendsOfFriends => __('Friends of friends'),
            self::Everyone => __('Everyone'),
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::OnlyMe => __('A private note to yourself'),
            self::Circle => __('The few people you have picked'),
            self::Friends => __('People you are friends with'),
            self::FriendsOfFriends => __('Your friends and their friends'),
            self::Everyone => __('Anyone with an account here'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::OnlyMe => 'lock',
            self::Circle => 'circle-dot',
            self::Friends => 'users',
            self::FriendsOfFriends => 'network',
            self::Everyone => 'globe',
        };
    }

    /**
     * The levels a post can be shared with, closest first.
     *
     * @return list<self>
     */
    public static function forPosts(): array
    {
        return [self::Circle, self::Friends, self::FriendsOfFriends, self::Everyone, self::OnlyMe];
    }

    /**
     * The levels a setting about other people can take (profile, messages, gestures).
     *
     * @return list<self>
     */
    public static function forSettings(): array
    {
        return [self::Circle, self::Friends, self::FriendsOfFriends, self::Everyone];
    }

    /**
     * The levels a member can limit search to. Never Circle: a Circle is a list you pick, and
     * nobody can ask to join someone else's.
     *
     * @return list<self>
     */
    public static function forSearch(): array
    {
        return [self::Friends, self::FriendsOfFriends, self::Everyone];
    }

    /**
     * Values module code still writes, read as the nearest level that is no wider.
     * The feed module's own publish action stores "followers".
     */
    public const LEGACY = ['followers' => self::Friends];

    /**
     * A stored value, read safely: anything unknown is treated as the tightest level, so a
     * typo or a value from an older release never opens something up.
     */
    public static function read(mixed $value): self
    {
        if (! is_string($value)) {
            return self::OnlyMe;
        }

        return self::tryFrom($value) ?? self::LEGACY[$value] ?? self::OnlyMe;
    }

    /**
     * Every stored value that means this level, legacy spellings included.
     *
     * @return list<string>
     */
    public function storedAs(): array
    {
        return [$this->value, ...array_keys(array_filter(self::LEGACY, fn (self $level): bool => $level === $this))];
    }
}

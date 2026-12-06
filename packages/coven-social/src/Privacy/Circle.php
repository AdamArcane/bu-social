<?php

declare(strict_types=1);

namespace Coven\Social\Privacy;

use Illuminate\Support\Facades\DB;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * A member's Circle: a short list of people they picked by hand. It is private. Nobody is told
 * they are on it, and it is never shown to anyone but its owner. Being in someone's Circle does
 * not need a friendship or a follow.
 */
final readonly class Circle
{
    public function __construct(private Closeness $closeness, private Blocks $blocks) {}

    public static function limit(): int
    {
        return max(1, (int) config('coven.privacy.circle_limit', 25));
    }

    public function includes(Profile $owner, Profile $member): bool
    {
        return in_array((string) $member->getKey(), $this->closeness->circleMemberIds((string) $owner->getKey()), true);
    }

    public function count(Profile $owner): int
    {
        return count($this->closeness->circleMemberIds((string) $owner->getKey()));
    }

    public function add(Profile $owner, Profile $member): void
    {
        $ownerId = (string) $owner->getKey();
        $memberId = (string) $member->getKey();

        if ($ownerId === $memberId) {
            throw new PrivacyRefused(__('You are always in your own Circle.'));
        }

        if ($this->blocks->between($ownerId, $memberId)) {
            throw new PrivacyRefused(__('You cannot add this person.'));
        }

        if ($this->includes($owner, $member)) {
            return;
        }

        if ($this->count($owner) >= self::limit()) {
            throw new PrivacyRefused(__('Your Circle is full at :limit people. Take someone out first.', ['limit' => self::limit()]));
        }

        DB::table('coven_circle_members')->insertOrIgnore([
            'owner_profile_id' => $ownerId,
            'member_profile_id' => $memberId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->closeness->flush();
    }

    public function remove(Profile $owner, Profile $member): void
    {
        DB::table('coven_circle_members')
            ->where('owner_profile_id', $owner->getKey())
            ->where('member_profile_id', $member->getKey())
            ->delete();

        $this->closeness->flush();
    }
}

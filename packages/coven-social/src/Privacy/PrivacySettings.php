<?php

declare(strict_types=1);

namespace Coven\Social\Privacy;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Liberu\SocialNetwork\Profiles\Models\Profile;

/**
 * A member's privacy choices that are not stored on a single post: who sees their profile
 * (the profile's own `visibility` column) and the audience new posts start with.
 */
final readonly class PrivacySettings
{
    public function profileLevel(Profile $profile): Level
    {
        $level = Level::read($profile->visibility);

        // A profile is never "only me": its name and handle are always findable.
        return $level === Level::OnlyMe ? Level::Circle : $level;
    }

    public function setProfileLevel(Profile $profile, Level $level): void
    {
        if (! in_array($level, Level::forSettings(), true)) {
            throw new InvalidArgumentException('A profile cannot be shared at that level.');
        }

        $profile->forceFill(['visibility' => $level->value])->save();
    }

    public function postDefault(Profile $profile): Level
    {
        $stored = DB::table('coven_privacy_settings')->where('profile_id', $profile->getKey())->value('post_default');

        return $stored === null ? self::defaultPostLevel() : Level::read($stored);
    }

    public function setPostDefault(Profile $profile, Level $level): void
    {
        if (! in_array($level, Level::forPosts(), true)) {
            throw new InvalidArgumentException('Posts cannot default to that level.');
        }

        DB::table('coven_privacy_settings')->upsert(
            [['profile_id' => $profile->getKey(), 'post_default' => $level->value, 'created_at' => now(), 'updated_at' => now()]],
            ['profile_id'],
            ['post_default', 'updated_at'],
        );
    }

    public static function defaultPostLevel(): Level
    {
        return Level::tryFrom((string) config('coven.privacy.post_default', Level::Friends->value)) ?? Level::Friends;
    }
}

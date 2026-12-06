<?php

declare(strict_types=1);

namespace Coven\Social\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Profiles\Models\Profile;

final class Avatar
{
    public static function url(Profile $profile, ?Model $user): ?string
    {
        if (is_string($profile->avatar_path) && $profile->avatar_path !== '') {
            return str_starts_with($profile->avatar_path, 'http') ? $profile->avatar_path : Storage::disk('public')->url($profile->avatar_path);
        }

        // Only an uploaded photo: Jetstream's fallback is a third-party initials service,
        // and the avatar component draws its own initials instead.
        if ($user !== null && $user->getAttribute('profile_photo_path')) {
            return $user->getAttribute('profile_photo_url');
        }

        return null;
    }
}

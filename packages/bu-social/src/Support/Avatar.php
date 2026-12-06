<?php

declare(strict_types=1);

namespace bu\Social\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Profiles\Models\Profile;

final class Avatar
{
    public static function url(Profile $profile, ?Model $user): ?string
    {
        if (is_string($profile->avatar_path) && $profile->avatar_path !== '') {
            return str_starts_with($profile->avatar_path, 'http') ? $profile->avatar_path : self::local(Storage::disk(ImageStore::diskName())->url($profile->avatar_path));
        }

        // Only an uploaded photo: Jetstream's fallback is a third-party initials service,
        // and the avatar component draws its own initials instead.
        if ($user !== null && $user->getAttribute('profile_photo_path')) {
            return self::local((string) $user->getAttribute('profile_photo_url'));
        }

        return null;
    }

    /**
     * A file on this app's own host, as a root-relative path. The public disk builds its URLs
     * from APP_URL, which is wrong whenever the site is reached by another name (a phone over
     * Tailscale reaching a DDEV site, say), and the photo shows as a broken image. A path works
     * on every name the site answers to. Files elsewhere, such as a CDN, keep their full URL.
     */
    private static function local(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($host) || $host !== $appHost) {
            return $url;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        return $path.(is_string($query) ? '?'.$query : '');
    }
}

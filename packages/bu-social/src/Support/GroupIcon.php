<?php

declare(strict_types=1);

namespace bu\Social\Support;

use Illuminate\Support\Facades\Storage;

/** Where a group's uploaded icon lives and how it is served: on the public media disk, like avatars. */
final class GroupIcon
{
    public const DIRECTORY = 'group-icons';

    /** Largest upload, in kilobytes. The browser also shrinks it to a small square before saving. */
    public const MAX_KILOBYTES = 1024;

    /** @var list<string> */
    public const TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

    /** The disk icons are stored on and served from (BU_MEDIA_DISK), the one avatars use. */
    public static function disk(): string
    {
        return ImageStore::diskName();
    }

    /** The icon's URL as a root-relative path, or null when the group has none. */
    public static function url(mixed $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        return Avatar::local(Storage::disk(self::disk())->url($path));
    }

    /** Removes a replaced or discarded icon file. A missing file is not an error. */
    public static function forget(mixed $path): void
    {
        if (is_string($path) && $path !== '') {
            Storage::disk(self::disk())->delete($path);
        }
    }
}

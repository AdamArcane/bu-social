<?php

declare(strict_types=1);

namespace Coven\Social\Support;

use Illuminate\Support\Facades\Storage;

/** Where a group's uploaded icon lives and how it is served. */
final class GroupIcon
{
    public const DISK = 'public';

    public const DIRECTORY = 'group-icons';

    /** Largest upload, in kilobytes. The browser also shrinks it to a small square before saving. */
    public const MAX_KILOBYTES = 1024;

    /** @var list<string> */
    public const TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

    /** The icon's URL as a root-relative path, or null when the group has none. */
    public static function url(mixed $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        return Avatar::local(Storage::disk(self::DISK)->url($path));
    }

    /** Removes a replaced or discarded icon file. A missing file is not an error. */
    public static function forget(mixed $path): void
    {
        if (is_string($path) && $path !== '') {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}

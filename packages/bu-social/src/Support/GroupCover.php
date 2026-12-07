<?php

declare(strict_types=1);

namespace bu\Social\Support;

use bu\Social\Safety\Moderators;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\UploadedFile;
use Liberu\SocialNetwork\Communities\Models\Community;
use RuntimeException;

/**
 * A group's cover photo. It is cropped to a wide 3:1 band, resized and re-encoded like every other
 * upload, then kept on the private disk and served by the app, so a private group's cover is only
 * ever seen by the people who can see the group.
 */
final class GroupCover
{
    public const DIRECTORY = 'group-covers';

    /** Width over height of the stored band. */
    public const ASPECT = 3.0;

    /** Largest upload, in kilobytes. It is shrunk to a few hundred before it is kept. */
    public const MAX_KILOBYTES = 5120;

    /** Narrowest upload, in pixels: anything smaller blurs when stretched across the page. */
    public const MIN_WIDTH = 900;

    /** @var list<string> */
    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return string the stored path
     *
     * @throws RuntimeException when the file cannot be decoded or written
     */
    public static function store(UploadedFile $file): string
    {
        return app(ImageStore::class)->store($file, self::DIRECTORY, 'cover', private: true, aspect: self::ASPECT)
            ?? throw new RuntimeException('The cover photo could not be read as an image.');
    }

    /** The app route that serves the cover, or null when the group has none. The path in the query busts the cache when it changes. */
    public static function url(Community $group): ?string
    {
        $path = $group->getAttribute('cover_path');

        return is_string($path) && $path !== ''
            ? route('bu.groups.cover', ['group' => $group->getAttribute('slug'), 'v' => substr(md5($path), 0, 8)], false)
            : null;
    }

    /** Whether this person may see the cover: anyone in a public group, only members (and site administrators) in a private one. */
    public static function visibleTo(Authenticatable $viewer, Community $group, bool $isActiveMember): bool
    {
        return $group->getAttribute('visibility') === 'public' || $isActiveMember || Moderators::allows($viewer);
    }

    /** Removes a replaced or discarded cover file. A missing file is not an error. */
    public static function forget(mixed $path): void
    {
        if (is_string($path) && $path !== '') {
            app(ImageStore::class)->disk(private: true)->delete($path);
        }
    }
}

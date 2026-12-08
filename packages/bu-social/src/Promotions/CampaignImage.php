<?php

declare(strict_types=1);

namespace bu\Social\Promotions;

use bu\Social\Support\Avatar;
use bu\Social\Support\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A campaign's artwork. Cropped to a 16:9 band, resized and re-encoded like every other upload,
 * and kept on BeU's own public media disk, so a member's browser never contacts anyone else for it.
 */
final class CampaignImage
{
    public const DIRECTORY = 'promotions';

    public const ASPECT = 16 / 9;

    /** Largest upload, in kilobytes. */
    public const MAX_KILOBYTES = 3072;

    /** Narrowest upload, in pixels: anything smaller blurs in the card. */
    public const MIN_WIDTH = 600;

    /** Largest edge of an upload, in pixels. */
    public const MAX_EDGE = 4000;

    /** @var list<string> */
    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return string the stored path
     *
     * @throws RuntimeException when the file cannot be decoded or written
     */
    public static function store(UploadedFile $file): string
    {
        return app(ImageStore::class)->store($file, self::DIRECTORY, 'promotion', aspect: self::ASPECT)
            ?? throw new RuntimeException('The artwork could not be read as an image.');
    }

    public static function url(Campaign $campaign): ?string
    {
        return filled($campaign->image_path) ? Avatar::local(Storage::disk(ImageStore::diskName())->url($campaign->image_path)) : null;
    }

    /** Removes a replaced or discarded file. A missing file is not an error. */
    public static function forget(?string $path): void
    {
        if (filled($path)) {
            Storage::disk(ImageStore::diskName())->delete($path);
        }
    }
}

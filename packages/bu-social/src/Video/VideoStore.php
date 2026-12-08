<?php

declare(strict_types=1);

namespace bu\Social\Video;

use bu\Social\Support\ImageStore;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Decides whether an uploaded video may be kept, then keeps it, on the private disk under a random
 * name. The browser's claims (name, type, size) are never trusted: the size comes from the file,
 * the type from its own first bytes, and the length from its container header. The video is stored
 * as uploaded, not converted, so only the formats browsers play natively are accepted.
 */
final readonly class VideoStore
{
    private const TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];

    public function __construct(private VideoDuration $durations, private ImageStore $images) {}

    /**
     * @return array{extension: string, seconds: int}
     *
     * @throws InvalidVideo when the file is too big, not an MP4 or WebM, unreadable, or too long
     */
    public function inspect(UploadedFile $file): array
    {
        $path = (string) $file->getRealPath();

        if ((int) filesize($path) > (int) config('bu.video.max_kb') * 1024) {
            throw InvalidVideo::tooBig();
        }

        $type = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        $extension = self::TYPES[$type] ?? throw InvalidVideo::wrongType();
        $seconds = $this->durations->seconds($path, $extension);

        if ($seconds > (int) config('bu.video.max_seconds')) {
            throw InvalidVideo::tooLong();
        }

        return ['extension' => $extension, 'seconds' => (int) ceil($seconds)];
    }

    /**
     * @throws InvalidVideo when the file may not be kept
     * @throws RuntimeException when the disk refuses it
     */
    public function store(UploadedFile $file): StoredVideo
    {
        ['extension' => $extension, 'seconds' => $seconds] = $this->inspect($file);

        $target = 'following-videos/'.Str::uuid()->toString().'.'.$extension;
        $stream = fopen((string) $file->getRealPath(), 'rb');

        try {
            $stored = $this->images->disk(private: true)->put($target, $stream);
        } finally {
            fclose($stream);
        }

        return $stored ? new StoredVideo($target, $seconds) : throw new RuntimeException("The {$target} video could not be written to disk ".ImageStore::diskName(private: true).'.');
    }
}

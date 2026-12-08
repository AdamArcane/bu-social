<?php

declare(strict_types=1);

namespace bu\Social\Video;

use RuntimeException;

/** An uploaded video that cannot be kept, with the reason in words a member can act on. */
final class InvalidVideo extends RuntimeException
{
    public static function wrongType(): self
    {
        return new self(__('That file is not a video we can play. Use an MP4 or WebM video.'));
    }

    public static function tooBig(): self
    {
        return new self(__('That video is too big. Videos can be up to :size MB.', ['size' => intdiv((int) config('bu.video.max_kb'), 1024)]));
    }

    public static function tooLong(): self
    {
        return new self(__('That video is too long. Videos can be up to :seconds seconds.', ['seconds' => (int) config('bu.video.max_seconds')]));
    }

    public static function unreadable(): self
    {
        return new self(__('We could not read that video. Try saving it again as an MP4 or WebM and upload that.'));
    }
}

<?php

declare(strict_types=1);

namespace bu\Social\Video;

/**
 * How long an MP4 or WebM plays, read from the container's own header. No program is run and no
 * frame is decoded: an MP4 states its length in the "mvhd" box inside "moov", a WebM in the
 * "Duration" element of its "Info" segment. A file that does not state one (a live recording
 * that was never finalised, a fragmented MP4) cannot be measured and is refused rather than guessed.
 *
 * The header is what the file claims. The size limit is what bounds a file that lies about it.
 */
final class VideoDuration
{
    private const MAX_ELEMENTS = 5000;

    private const MOOV = 'moov';

    private const MVHD = 'mvhd';

    private const SEGMENT = 0x18538067;

    private const INFO = 0x1549A966;

    private const TIMECODE_SCALE = 0x2AD7B1;

    private const DURATION = 0x4489;

    /**
     * @param  string  $extension  "mp4" or "webm", from the file's own bytes
     * @return float seconds
     *
     * @throws InvalidVideo when the length cannot be read
     */
    public function seconds(string $path, string $extension): float
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw InvalidVideo::unreadable();
        }

        try {
            $seconds = $extension === 'webm' ? $this->webm($handle) : $this->mp4($handle);
        } finally {
            fclose($handle);
        }

        return is_finite($seconds) && $seconds > 0 ? $seconds : throw InvalidVideo::unreadable();
    }

    /** @param  resource  $handle */
    private function mp4($handle): float
    {
        $end = (int) fstat($handle)['size'];
        $moov = $this->mp4Box($handle, 0, $end, self::MOOV);
        $mvhd = $moov === null ? null : $this->mp4Box($handle, $moov[0], $moov[1], self::MVHD);

        if ($mvhd === null) {
            throw InvalidVideo::unreadable();
        }

        fseek($handle, $mvhd[0]);
        $version = ord((string) fread($handle, 1));
        fseek($handle, $mvhd[0] + 4 + ($version === 1 ? 16 : 8));
        $timescale = $this->uint($handle, 4);
        $duration = $this->uint($handle, $version === 1 ? 8 : 4);

        return $timescale > 0 ? $duration / $timescale : throw InvalidVideo::unreadable();
    }

    /**
     * The body of the first box of a type between two offsets, as [start, end], or null.
     *
     * @param  resource  $handle
     * @return array{int, int}|null
     */
    private function mp4Box($handle, int $from, int $to, string $type): ?array
    {
        for ($offset = $from, $seen = 0; $offset + 8 <= $to && $seen < self::MAX_ELEMENTS; $seen++) {
            fseek($handle, $offset);
            $size = $this->uint($handle, 4);
            $name = (string) fread($handle, 4);
            $header = 8;

            if ($size === 1) {
                $size = $this->uint($handle, 8);
                $header = 16;
            } elseif ($size === 0) {
                $size = $to - $offset;
            }

            if ($size < $header || $offset + $size > $to) {
                throw InvalidVideo::unreadable();
            }

            if ($name === $type) {
                return [$offset + $header, $offset + $size];
            }

            $offset += $size;
        }

        return null;
    }

    /** @param  resource  $handle */
    private function webm($handle): float
    {
        $end = (int) fstat($handle)['size'];

        for ($seen = 0; $seen < self::MAX_ELEMENTS && ftell($handle) < $end; $seen++) {
            $id = $this->vint($handle, keepMarker: true);
            $size = $this->vint($handle, keepMarker: false);

            if ($id === null || $size === null) {
                break;
            }

            if ($id[0] === self::SEGMENT) {
                continue;
            }

            if ($size[1]) {
                throw InvalidVideo::unreadable();
            }

            if ($id[0] === self::INFO) {
                return $this->webmInfo($handle, ftell($handle) + $size[0], $end);
            }

            fseek($handle, $size[0], SEEK_CUR);
        }

        throw InvalidVideo::unreadable();
    }

    /** @param  resource  $handle */
    private function webmInfo($handle, int $to, int $fileEnd): float
    {
        $scale = 1_000_000;
        $duration = null;

        for ($seen = 0; $seen < self::MAX_ELEMENTS && ftell($handle) < min($to, $fileEnd); $seen++) {
            $id = $this->vint($handle, keepMarker: true);
            $size = $this->vint($handle, keepMarker: false);

            if ($id === null || $size === null || $size[1]) {
                break;
            }

            if ($id[0] === self::TIMECODE_SCALE && $size[0] > 0 && $size[0] <= 8) {
                $scale = $this->unsigned((string) fread($handle, $size[0]));
            } elseif ($id[0] === self::DURATION && in_array($size[0], [4, 8], true)) {
                $bytes = (string) fread($handle, $size[0]);
                $duration = $size[0] === 4 ? unpack('G', $bytes)[1] : unpack('E', $bytes)[1];
            } else {
                fseek($handle, $size[0], SEEK_CUR);
            }
        }

        return $duration === null ? throw InvalidVideo::unreadable() : $duration * $scale / 1_000_000_000;
    }

    /**
     * An EBML variable length integer: [value, unknown size?].
     *
     * @param  resource  $handle
     * @return array{int, bool}|null
     */
    private function vint($handle, bool $keepMarker): ?array
    {
        $first = fread($handle, 1);

        if ($first === false || $first === '') {
            return null;
        }

        $byte = ord($first);
        $length = 1;

        for ($mask = 0x80; $length <= 8 && ($byte & $mask) === 0; $mask >>= 1) {
            $length++;
        }

        if ($length > 8) {
            return null;
        }

        $rest = $length > 1 ? (string) fread($handle, $length - 1) : '';

        if (strlen($rest) !== $length - 1) {
            return null;
        }

        $value = $keepMarker ? $byte : $byte & ($mask - 1);
        $unknown = ($byte & ($mask - 1)) === $mask - 1;

        foreach (str_split($rest) as $char) {
            $value = ($value << 8) | ord($char);
            $unknown = $unknown && ord($char) === 0xFF;
        }

        return [$value, ! $keepMarker && $unknown];
    }

    private function unsigned(string $bytes): int
    {
        $value = 0;

        foreach (str_split($bytes) as $char) {
            $value = ($value << 8) | ord($char);
        }

        return $value;
    }

    /** @param  resource  $handle */
    private function uint($handle, int $bytes): int
    {
        $data = (string) fread($handle, $bytes);

        return strlen($data) === $bytes ? $this->unsigned($data) : throw InvalidVideo::unreadable();
    }
}

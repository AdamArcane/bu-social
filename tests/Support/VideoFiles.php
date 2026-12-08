<?php

namespace Tests\Support;

/**
 * Small, real containers: enough of an MP4 or WebM for the header to state a length, without a
 * single frame. The kind of file a phone or a screen recorder would also start with.
 */
final class VideoFiles
{
    /** An MP4 whose movie header says it plays for $seconds, padded to $bytes in total. */
    public static function mp4(float $seconds, int $bytes = 0, int $version = 0): string
    {
        $timescale = 1000;
        $mvhd = $version === 1
            ? pack('C', 1)."\0\0\0".pack('J', 0).pack('J', 0).pack('N', $timescale).pack('J', (int) ($seconds * $timescale))
            : pack('C', 0)."\0\0\0".pack('N', 0).pack('N', 0).pack('N', $timescale).pack('N', (int) ($seconds * $timescale));
        $mvhd .= str_repeat("\0", 80);

        $ftyp = self::box('ftyp', 'isom'.pack('N', 512).'isomiso2mp41');
        $moov = self::box('moov', self::box('mvhd', $mvhd));
        $file = $ftyp.$moov;

        return $bytes > strlen($file) + 8 ? $file.self::box('mdat', str_repeat("\0", $bytes - strlen($file) - 8)) : $file.self::box('mdat', '');
    }

    /** A WebM whose Info element says it plays for $seconds. */
    public static function webm(float $seconds, bool $withDuration = true): string
    {
        $header = self::element("\x1A\x45\xDF\xA3", self::element("\x42\x82", 'webm'));
        // Real files carry the names of the programs that wrote them before the duration, and those are longer than any number.
        $info = self::element("\x2A\xD7\xB1", pack('N', 1_000_000)).self::element("\x4D\x80", 'Lavf61.7.100').self::element("\x57\x41", 'Lavf61.7.100');

        if ($withDuration) {
            $info .= self::element("\x44\x89", pack('E', $seconds * 1000));
        }

        $segment = "\x18\x53\x80\x67\x01\xFF\xFF\xFF\xFF\xFF\xFF\xFF".self::element("\x15\x49\xA9\x66", $info).self::element("\x1F\x43\xB6\x75", "\0\0");

        return $header.$segment;
    }

    public static function box(string $type, string $body): string
    {
        return pack('N', 8 + strlen($body)).$type.$body;
    }

    private static function element(string $id, string $body): string
    {
        return $id.chr(0x80 | strlen($body)).$body;
    }
}

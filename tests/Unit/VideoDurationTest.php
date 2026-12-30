<?php

use bu\Social\Video\InvalidVideo;
use bu\Social\Video\VideoDuration;
use Tests\Support\VideoFiles;

function videoOnDisk(string $bytes): string
{
    $path = tempnam(sys_get_temp_dir(), 'bu-video');
    file_put_contents($path, $bytes);

    return $path;
}

afterEach(fn () => array_map('unlink', glob(sys_get_temp_dir().'/bu-video*') ?: []));

describe('reading how long a video plays', function () {
    it('reads an MP4 header', function (int $version) {
        expect((new VideoDuration())->seconds(videoOnDisk(VideoFiles::mp4(12.5, version: $version)), 'mp4'))->toBe(12.5);
    })->with([0, 1]);

    it('reads a WebM that a real recorder wrote', function () {
        expect((new VideoDuration())->seconds(__DIR__.'/../Fixtures/recorded-8s.webm', 'webm'))->toEqualWithDelta(9.96, 0.01);
    });

    it('finds the movie header when other boxes come first, and when the size is 64 bit', function () {
        $mvhd = VideoFiles::box('mvhd', pack('C', 0)."\0\0\0".pack('NNNN', 0, 0, 1000, 5000).str_repeat("\0", 80));
        $moov = VideoFiles::box('moov', VideoFiles::box('free', str_repeat('x', 20)).$mvhd);
        $wide = pack('N', 1).'free'.pack('J', 16 + 4).'abcd';
        $tail = VideoFiles::box('mdat', 'xx');

        expect((new VideoDuration())->seconds(videoOnDisk(VideoFiles::box('ftyp', 'isom').$wide.$moov.$tail), 'mp4'))->toBe(5.0);
    });

    it('lets a last box run to the end of the file', function () {
        $moov = pack('N', 0).'moov'.VideoFiles::box('mvhd', pack('C', 0)."\0\0\0".pack('NNNN', 0, 0, 1000, 2000).str_repeat("\0", 80));

        expect((new VideoDuration())->seconds(videoOnDisk(VideoFiles::box('ftyp', 'isom').$moov), 'mp4'))->toBe(2.0);
    });

    it('refuses what does not state a length', function (string $bytes, string $extension) {
        expect(fn () => (new VideoDuration())->seconds(videoOnDisk($bytes), $extension))->toThrow(InvalidVideo::class);
    })->with([
        'noise' => [str_repeat('abcdefgh', 100), 'mp4'],
        'an MP4 cut off inside its header' => [substr(VideoFiles::mp4(10), 0, 50), 'mp4'],
        'an MP4 whose box claims more than the file holds' => [VideoFiles::box('ftyp', 'isom').pack('N', 9999).'moov', 'mp4'],
    ]);

    it('says why in words a member can act on', function () {
        config(['bu.video.max_kb' => 51200, 'bu.video.max_seconds' => 60]);

        expect(InvalidVideo::tooBig()->getMessage())->toContain('50 MB')
            ->and(InvalidVideo::tooLong()->getMessage())->toContain('60 seconds')
            ->and(InvalidVideo::wrongType()->getMessage())->toContain('MP4 or WebM')
            ->and(InvalidVideo::unreadable()->getMessage())->toContain('could not read');
    });
});

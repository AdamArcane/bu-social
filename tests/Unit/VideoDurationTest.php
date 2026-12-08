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

    it('reads a WebM header', function () {
        expect((new VideoDuration())->seconds(videoOnDisk(VideoFiles::webm(42.25)), 'webm'))->toBe(42.25);
    });

    it('reads a WebM that a real recorder wrote', function () {
        expect((new VideoDuration())->seconds(__DIR__.'/../Fixtures/recorded-8s.webm', 'webm'))->toEqualWithDelta(9.96, 0.01);
    });

    it('reads a 32 bit WebM duration and falls back to the standard time scale', function () {
        $info = "\x44\x89\x84".pack('G', 30000.0);
        $webm = "\x1A\x45\xDF\xA3\x80\x18\x53\x80\x67\x01\xFF\xFF\xFF\xFF\xFF\xFF\xFF\x15\x49\xA9\x66".chr(0x80 | strlen($info)).$info;

        expect((new VideoDuration())->seconds(videoOnDisk($webm), 'webm'))->toBe(30.0);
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
        'an empty file' => ['', 'mp4'],
        'noise' => [str_repeat('abcdefgh', 100), 'mp4'],
        'an MP4 with no movie box' => [VideoFiles::box('ftyp', 'isom').VideoFiles::box('mdat', 'xx'), 'mp4'],
        'an MP4 with no movie header' => [VideoFiles::box('ftyp', 'isom').VideoFiles::box('moov', VideoFiles::box('free', 'xx')), 'mp4'],
        'an MP4 cut off inside its header' => [substr(VideoFiles::mp4(10), 0, 50), 'mp4'],
        'an MP4 whose box claims more than the file holds' => [VideoFiles::box('ftyp', 'isom').pack('N', 9999).'moov', 'mp4'],
        'an MP4 with a box smaller than its own header' => [VideoFiles::box('ftyp', 'isom').pack('N', 3).'moov', 'mp4'],
        'a fragmented MP4 that states no length' => [VideoFiles::mp4(0), 'mp4'],
        'an MP4 with a time scale of zero' => [VideoFiles::box('moov', VideoFiles::box('mvhd', pack('C', 0)."\0\0\0".pack('NNNN', 0, 0, 0, 5).str_repeat("\0", 80))), 'mp4'],
        'a WebM with no duration' => [VideoFiles::webm(10, withDuration: false), 'webm'],
        'a WebM with no segment' => ["\x1A\x45\xDF\xA3\x80", 'webm'],
        'a WebM cut off inside its size' => ["\x1A\x45\xDF\xA3\x01\x00", 'webm'],
        'a WebM whose element size is unknown' => ["\x1A\x45\xDF\xA3\x01\xFF\xFF\xFF\xFF\xFF\xFF\xFF", 'webm'],
        'a WebM with a corrupt marker' => ["\x1A\x45\xDF\xA3\x80\x00", 'webm'],
        'a WebM Info cut off' => ["\x18\x53\x80\x67\x01\xFF\xFF\xFF\xFF\xFF\xFF\xFF\x15\x49\xA9\x66\x90\x44\x89", 'webm'],
        'a WebM with a duration of the wrong width' => ["\x15\x49\xA9\x66\x83\x44\x89\x80", 'webm'],
        'a WebM with an unknown sized Info' => ["\x15\x49\xA9\x66\x01\xFF\xFF\xFF\xFF\xFF\xFF\xFF", 'webm'],
    ]);

    it('refuses a file that cannot be opened', function () {
        expect(fn () => @(new VideoDuration())->seconds('/no/such/video.mp4', 'mp4'))->toThrow(InvalidVideo::class);
    });

    it('says why in words a member can act on', function () {
        config(['bu.video.max_kb' => 51200, 'bu.video.max_seconds' => 60]);

        expect(InvalidVideo::tooBig()->getMessage())->toContain('50 MB')
            ->and(InvalidVideo::tooLong()->getMessage())->toContain('60 seconds')
            ->and(InvalidVideo::wrongType()->getMessage())->toContain('MP4 or WebM')
            ->and(InvalidVideo::unreadable()->getMessage())->toContain('could not read');
    });
});

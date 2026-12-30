<?php

use bu\Social\Embeds\Embed;
use bu\Social\Embeds\EmbedParser;
use bu\Social\Embeds\InvalidEmbed;

function parsedEmbed(string $link): Embed
{
    return app(EmbedParser::class)->parse($link);
}

it('reads every shape of YouTube link', function (string $link) {
    $embed = parsedEmbed($link);

    expect([$embed->platform, $embed->id, $embed->hash])->toBe(['youtube', 'dQw4w9WgXcQ', null]);
})->with([
    'watch' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    'short link' => 'https://youtu.be/dQw4w9WgXcQ',
    'shorts' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ',
]);

it('reads every shape of Vimeo link', function (string $link, ?string $hash) {
    $embed = parsedEmbed($link);

    expect([$embed->platform, $embed->id, $embed->hash])->toBe(['vimeo', '76979871', $hash]);
})->with([
    'plain' => ['https://vimeo.com/76979871', null],
    'player, unlisted' => ['https://player.vimeo.com/video/76979871?h=a1b2c3d4e5&title=0', 'a1b2c3d4e5'],
]);

it('refuses anything that is not a plain link to a video on an allowed site', function (string $input) {
    expect(fn () => parsedEmbed($input))->toThrow(InvalidEmbed::class, 'YouTube or Vimeo');
})->with([
    'javascript' => 'javascript:alert(1)',
    'lookalike suffix' => 'https://youtube.com.evil.com/watch?v=dQw4w9WgXcQ',
    'allowed host as a path' => 'https://evil.com/youtube.com/watch?v=dQw4w9WgXcQ',
    'credentials that look like the host' => 'https://youtube.com@evil.com/watch?v=dQw4w9WgXcQ',
    'pasted script' => '<script src="https://www.youtube.com/watch?v=dQw4w9WgXcQ"></script>',
    'a youtube id with other characters' => 'https://www.youtube.com/watch?v=dQw4w9Wg%22%3E',
]);

it('builds the player from the platform and id alone, never from what was pasted', function () {
    $youtube = parsedEmbed('https://youtu.be/dQw4w9WgXcQ?si=tracking&t=42&utm_source=x');
    $vimeo = parsedEmbed('https://vimeo.com/76979871/a1b2c3d4e5?share=copy');
    $listed = parsedEmbed('https://vimeo.com/76979871');

    expect($youtube->playerUrl())->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0&playsinline=1')
        ->and($vimeo->playerUrl())->toBe('https://player.vimeo.com/video/76979871?autoplay=1&dnt=1&h=a1b2c3d4e5')
        ->and($listed->playerUrl())->toBe('https://player.vimeo.com/video/76979871?autoplay=1&dnt=1');
});

it('cannot be made with an id that is not safe to put in a URL, or for a platform that is not allowed', function (string $platform, string $id, ?string $hash) {
    expect(fn () => new Embed($platform, $id, $hash))->toThrow(InvalidEmbed::class);
})->with([
    ['youtube', '../../etc/pw', null],
    ['vimeo', '76979871', 'not-a-hash'],
    ['dailymotion', 'x7tgad0', null],
]);

it('only ever builds a player on the hosts config names as embed hosts', function () {
    $hosts = collect(config('bu.embeds'))->pluck('embed_host');

    foreach (['https://youtu.be/dQw4w9WgXcQ', 'https://vimeo.com/76979871'] as $link) {
        expect($hosts)->toContain(parse_url(parsedEmbed($link)->playerUrl(), PHP_URL_HOST));
    }
});

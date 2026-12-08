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
    'watch with other parameters' => 'https://youtube.com/watch?feature=share&v=dQw4w9WgXcQ&t=42s',
    'mobile' => 'https://m.youtube.com/watch?v=dQw4w9WgXcQ',
    'short link' => 'https://youtu.be/dQw4w9WgXcQ',
    'short link with a time' => 'https://youtu.be/dQw4w9WgXcQ?si=abc&t=10',
    'shorts' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ',
    'embed' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
    'no-cookie embed' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
    'http' => 'http://www.youtube.com/watch?v=dQw4w9WgXcQ',
    'trailing slash' => 'https://youtu.be/dQw4w9WgXcQ/',
    'upper-case host' => 'https://WWW.YouTube.com/watch?v=dQw4w9WgXcQ',
    'surrounding whitespace' => "  https://youtu.be/dQw4w9WgXcQ\n",
]);

it('reads every shape of Vimeo link', function (string $link, ?string $hash) {
    $embed = parsedEmbed($link);

    expect([$embed->platform, $embed->id, $embed->hash])->toBe(['vimeo', '76979871', $hash]);
})->with([
    'plain' => ['https://vimeo.com/76979871', null],
    'www' => ['https://www.vimeo.com/76979871', null],
    'unlisted, hash in the path' => ['https://vimeo.com/76979871/a1b2c3d4e5', 'a1b2c3d4e5'],
    'unlisted, hash in the query' => ['https://vimeo.com/76979871?h=a1b2c3d4e5', 'a1b2c3d4e5'],
    'player' => ['https://player.vimeo.com/video/76979871', null],
    'player, unlisted' => ['https://player.vimeo.com/video/76979871?h=a1b2c3d4e5&title=0', 'a1b2c3d4e5'],
]);

it('refuses anything that is not a plain link to a video on an allowed site', function (string $input) {
    expect(fn () => parsedEmbed($input))->toThrow(InvalidEmbed::class, 'YouTube or Vimeo');
})->with([
    'empty' => '',
    'words' => 'my favourite video',
    'javascript' => 'javascript:alert(1)',
    'javascript that mentions a host' => 'javascript://youtube.com/%0aalert(1)',
    'data' => 'data:text/html,<script>alert(1)</script>',
    'ftp' => 'ftp://youtube.com/watch?v=dQw4w9WgXcQ',
    'no scheme' => 'youtube.com/watch?v=dQw4w9WgXcQ',
    'protocol-relative' => '//youtube.com/watch?v=dQw4w9WgXcQ',
    'lookalike suffix' => 'https://youtube.com.evil.com/watch?v=dQw4w9WgXcQ',
    'lookalike prefix' => 'https://evilyoutube.com/watch?v=dQw4w9WgXcQ',
    'lookalike dash' => 'https://youtube.com-evil.com/watch?v=dQw4w9WgXcQ',
    'a subdomain of an allowed host' => 'https://evil.youtube.com/watch?v=dQw4w9WgXcQ',
    'allowed host as a path' => 'https://evil.com/youtube.com/watch?v=dQw4w9WgXcQ',
    'allowed host as a query' => 'https://evil.com/?u=https://youtube.com/watch?v=dQw4w9WgXcQ',
    'credentials that look like the host' => 'https://youtube.com@evil.com/watch?v=dQw4w9WgXcQ',
    'credentials on an allowed host' => 'https://user:pass@youtube.com/watch?v=dQw4w9WgXcQ',
    'a port' => 'https://youtube.com:8080/watch?v=dQw4w9WgXcQ',
    'a trailing dot' => 'https://youtube.com./watch?v=dQw4w9WgXcQ',
    'a lookalike letter' => 'https://yоutube.com/watch?v=dQw4w9WgXcQ',
    'pasted iframe code' => '<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" width="560" height="315"></iframe>',
    'pasted script' => '<script src="https://www.youtube.com/watch?v=dQw4w9WgXcQ"></script>',
    'a link with a script after it' => 'https://youtu.be/dQw4w9WgXcQ"><script>alert(1)</script>',
    'two links' => 'https://youtu.be/dQw4w9WgXcQ https://youtu.be/dQw4w9WgXcR',
    'a link inside text' => 'watch this https://youtu.be/dQw4w9WgXcQ',
    'a backtick' => 'https://youtu.be/dQw4w9WgXc`',
    'a youtube id that is too short' => 'https://youtu.be/dQw4w9WgXc',
    'a youtube id that is too long' => 'https://youtu.be/dQw4w9WgXcQQ',
    'a youtube id with other characters' => 'https://www.youtube.com/watch?v=dQw4w9Wg%22%3E',
    'a youtube id made of an array' => 'https://www.youtube.com/watch?v[]=dQw4w9WgXcQ',
    'a youtube page that is not a video' => 'https://www.youtube.com/@somechannel',
    'the youtube home page' => 'https://www.youtube.com/',
    'a youtube playlist' => 'https://www.youtube.com/playlist?list=PL0123456789',
    'a vimeo page that is not a video' => 'https://vimeo.com/staffpicks',
    'a vimeo id with letters' => 'https://vimeo.com/76979871abc',
    'a vimeo hash that is not hex' => 'https://vimeo.com/76979871/zzzzzzzzzz',
    'a vimeo hash that is too short' => 'https://vimeo.com/76979871?h=abc',
    'a vimeo id too long to be one' => 'https://vimeo.com/1234567890123',
    'the vimeo player without a video' => 'https://player.vimeo.com/video/',
    'a site that is not allowed' => 'https://www.dailymotion.com/video/x7tgad0',
    'an ip address' => 'https://127.0.0.1/watch?v=dQw4w9WgXcQ',
]);

it('builds the player from the platform and id alone, never from what was pasted', function () {
    $youtube = parsedEmbed('https://youtu.be/dQw4w9WgXcQ?si=tracking&t=42&utm_source=x');
    $vimeo = parsedEmbed('https://vimeo.com/76979871/a1b2c3d4e5?share=copy');
    $listed = parsedEmbed('https://vimeo.com/76979871');

    expect($youtube->playerUrl())->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0&playsinline=1')
        ->and($vimeo->playerUrl())->toBe('https://player.vimeo.com/video/76979871?autoplay=1&dnt=1&h=a1b2c3d4e5')
        ->and($listed->playerUrl())->toBe('https://player.vimeo.com/video/76979871?autoplay=1&dnt=1');
});

it('comes back to the same video from its canonical address', function (string $link) {
    $embed = parsedEmbed($link);

    expect(parsedEmbed($embed->canonicalUrl())->equals($embed))->toBeTrue();
})->with([
    'https://youtube.com/shorts/dQw4w9WgXcQ',
    'https://vimeo.com/76979871',
    'https://player.vimeo.com/video/76979871?h=a1b2c3d4e5',
]);

it('cannot be made with an id that is not safe to put in a URL, or for a platform that is not allowed', function (string $platform, string $id, ?string $hash) {
    expect(fn () => new Embed($platform, $id, $hash))->toThrow(InvalidEmbed::class);
})->with([
    ['youtube', 'dQw4w9WgXc"', null],
    ['youtube', '../../etc/pw', null],
    ['vimeo', '12/../34', null],
    ['vimeo', '76979871', 'not-a-hash'],
    ['youtube', 'dQw4w9WgXcQ', 'a1b2c3d4e5'],
    ['dailymotion', 'x7tgad0', null],
]);

it('names the platforms from config, so adding one is a config change', function () {
    expect(parsedEmbed('https://youtu.be/dQw4w9WgXcQ')->name())->toBe('YouTube')
        ->and(parsedEmbed('https://vimeo.com/76979871')->name())->toBe('Vimeo');
});

it('only ever builds a player on the hosts config names as embed hosts', function () {
    $hosts = collect(config('bu.embeds'))->pluck('embed_host');

    foreach (['https://youtu.be/dQw4w9WgXcQ', 'https://vimeo.com/76979871'] as $link) {
        expect($hosts)->toContain(parse_url(parsedEmbed($link)->playerUrl(), PHP_URL_HOST));
    }
});

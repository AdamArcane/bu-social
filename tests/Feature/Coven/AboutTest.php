<?php

use bu\Social\Releases\Releases;
use Illuminate\Support\Facades\File;

function releaseFixture(string $version, array $files): Releases
{
    $dir = sys_get_temp_dir().'/bu-releases-'.uniqid();
    File::makeDirectory($dir);
    File::put($dir.'/VERSION', $version."\n");
    File::makeDirectory($dir.'/releases');

    foreach ($files as $name => $contents) {
        File::put($dir.'/releases/'.$name, $contents);
    }

    $GLOBALS['releaseFixtureDirs'][] = $dir;

    return new Releases($dir.'/VERSION', $dir.'/releases');
}

function releaseNotes(string $title, string $body = 'Something new.', string $date = '2026-12-01'): string
{
    return "---\ntitle: {$title}\ndate: {$date}\n---\n\n{$body}\n";
}

afterEach(function () {
    foreach ($GLOBALS['releaseFixtureDirs'] ?? [] as $dir) {
        File::deleteDirectory($dir);
    }
    $GLOBALS['releaseFixtureDirs'] = [];
});

it('ships release notes for the version in the VERSION file, and every file in the releases directory is well formed', function () {
    $releases = app(Releases::class);

    expect($releases->current()->version)->toBe($releases->version())
        ->and($releases->previous()->every(fn ($release) => version_compare($release->version, $releases->version(), '<')))->toBeTrue();
});

it('puts the current release first and the earlier ones newest first, ordering versions as numbers', function () {
    $releases = releaseFixture('0.10.0', [
        '0.9.0.md' => releaseNotes('Nine'),
        '0.10.0.md' => releaseNotes('Ten'),
        '0.2.1.md' => releaseNotes('Two point one'),
        '0.11.0.md' => releaseNotes('Drafted ahead'),
    ]);

    expect($releases->current()->title)->toBe('Ten')
        ->and($releases->previous()->pluck('version')->all())->toBe(['0.9.0', '0.2.1']);
});

it('throws when the current version has no notes, a file is misnamed, or its front matter is incomplete', function (string $name, string $contents) {
    $releases = releaseFixture('1.0.0', [$name => $contents]);

    expect(fn () => $releases->current())->toThrow(RuntimeException::class);
})->with([
    'no notes for the version' => ['0.9.0.md', releaseNotes('Old')],
    'not named for a version' => ['notes.md', releaseNotes('Misnamed')],
    'no front matter' => ['1.0.0.md', 'Just words'],
    'no date' => ['1.0.0.md', "---\ntitle: Missing date\n---\nBody"],
]);

it('throws when VERSION is not a version number', function () {
    expect(fn () => releaseFixture('v1', [])->version())->toThrow(RuntimeException::class);
});

it('offers About in the account menu with the version, and the pop-up carries the basics and every release', function () {
    $releases = releaseFixture('0.3.0', [
        '0.3.0.md' => releaseNotes('Current title', "- **Fresh thing.** Now there.\n", '2026-12-07'),
        '0.2.0.md' => releaseNotes('Middle title', 'Middle body.', '2026-12-03'),
        '0.1.0.md' => releaseNotes('First title', 'First body.', '2026-12-01'),
    ]);
    app()->instance(Releases::class, $releases);
    config(['bu.contact.email' => 'hello@example.test']);

    $this->actingAs(buMember())->get(route('bu.home'))
        ->assertOk()
        ->assertSee('About '.config('bu.brand.name'))
        ->assertSee('v0.3.0')
        ->assertSee(config('bu.brand.tagline'))
        ->assertSee(route('bu.terms'), false)
        ->assertSee(route('bu.privacy-policy'), false)
        ->assertSee('mailto:hello@example.test', false)
        ->assertSee('Fresh thing.')
        ->assertSee('December 7, 2026')
        ->assertSee('Previous releases')
        ->assertSeeInOrder(['Current title', 'Middle title', 'First title']);
});

it('shows release notes through the restricted renderer, so raw HTML never reaches the page', function () {
    app()->instance(Releases::class, releaseFixture('0.1.0', [
        '0.1.0.md' => releaseNotes('Safe', '<script>alert(1)</script> and [a link](javascript:alert(2))'),
    ]));

    $this->actingAs(buMember())->get(route('bu.home'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:alert(2)', false);
});

it('has no Previous releases control on the first release', function () {
    app()->instance(Releases::class, releaseFixture('0.1.0', ['0.1.0.md' => releaseNotes('Only')]));

    $this->actingAs(buMember())->get(route('bu.home'))->assertOk()->assertDontSee('Previous releases');
});

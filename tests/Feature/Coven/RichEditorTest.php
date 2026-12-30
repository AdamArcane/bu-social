<?php

use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Post;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;

/** Two frames, one pixel each, looping: the smallest GIF that actually animates. */
function richAnimatedGif(int $paddedTo = 0): string
{
    $frame = hex2bin('21f904000a000000'.'2c00000000010001000002'.'0244010000');
    $gif = 'GIF89a'.hex2bin('01000100800000').hex2bin('000000ffffff').hex2bin('21ff0b4e45545343415045322e300301000000').$frame.$frame.';';

    return $gif.str_repeat("\0", max(0, $paddedTo - strlen($gif)));
}

function richUpload(string $name, string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $contents);
}

function richStill(string $type): string
{
    $image = imagecreatetruecolor(40, 30);
    ob_start();
    $type === 'png' ? imagepng($image) : imagejpeg($image);

    return (string) ob_get_clean();
}

/** What the editor opens with: the markup inside the contenteditable, which is all a writer sees. */
function richEditorContent(string $html): string
{
    preg_match('/x-rich-editor="[^"]*">(.*?)<\/div>\s*(?:@error|<|$)/s', $html, $matches);

    return $matches[1] ?? '';
}

function richPublish($user, string $body): Publication
{
    Livewire::actingAs($user)->test(Composer::class)->set('body', $body)->set('audience', 'public')->call('publish')->assertHasNoErrors();

    return Publication::query()->latest('created_at')->latest('id')->firstOrFail();
}

beforeEach(function () {
    Storage::fake('local');
    $this->seed(StarterGroupsSeeder::class);
    $this->user = buMember('Writer');
    $this->actingAs($this->user);
    $this->profile = app(GetProfile::class)->forUser($this->user->getKey());
    $this->group = Community::query()->where('slug', 'small-wins')->firstOrFail();
    Membership::query()->create(['community_id' => $this->group->getKey(), 'profile_id' => $this->profile->getKey(), 'status' => 'active']);
});

it('stores a post as the Markdown that was written and shows it formatted on the post page', function () {
    $post = richPublish($this->user, "A **good** day\n\n- tea\n- toast");

    expect($post->body)->toBe("A **good** day\n\n- tea\n- toast");

    Livewire::actingAs($this->user)->test(Post::class, ['post' => $post->getKey()])
        ->assertSeeHtml('<strong>good</strong>')
        ->assertSeeHtml('<li>tea</li>');
});

it('never lets a post put markup on the page', function () {
    $post = richPublish($this->user, '<script>alert(1)</script> [x](javascript:alert(1))');

    Livewire::actingAs($this->user)->test(Post::class, ['post' => $post->getKey()])
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('javascript:');
});

it('opens a post being edited as formatting, never as the Markdown it is stored as', function () {
    $post = richPublish($this->user, "A **good** day with _care_\n\n- tea\n- toast\n\n> calm\n\n[a link](https://example.com)");

    $composer = Livewire::actingAs($this->user)->test(Composer::class, ['post' => $post->getKey()])
        ->assertSet('body', "A **good** day with _care_\n\n- tea\n- toast\n\n> calm\n\n[a link](https://example.com)");
    $editor = richEditorContent($composer->html());

    expect($editor)->toContain('<strong>good</strong> day with <em>care</em>')->toContain('<li>tea</li>')->toContain('<blockquote>')->toContain('href="https://example.com"')
        ->not->toContain('**')->not->toContain('_care_')->not->toContain('[a link]');
});

it('keeps an animated GIF animated, as uploaded, on the private disk', function () {
    $gif = richAnimatedGif();
    expect(substr_count($gif, "\x21\xf9\x04"))->toBe(2);

    Livewire::actingAs($this->user)->test(Composer::class)
        ->set('audience', 'private')
        ->set('photo', richUpload('wave.gif', $gif))->set('photoAlt', 'A waving hand')
        ->call('publish')->assertHasNoErrors();

    $post = Publication::query()->sole();
    expect($post->photo_path)->toEndWith('.gif');
    expect(Storage::disk('local')->get($post->photo_path))->toBe($gif);

    $this->actingAs($this->user)->get(route('bu.post.photo', ['post' => $post->getKey()]))
        ->assertOk()->assertHeader('Content-Type', 'image/gif');
});

it('lets a GIF be up to 8 MB and a still photo up to 5 MB', function () {
    $component = Livewire::actingAs($this->user)->test(Composer::class)->set('audience', 'private');

    $component->set('photoAlt', 'A long GIF')->set('photo', richUpload('long.gif', richAnimatedGif(6 * 1024 * 1024)))->call('publish')->assertHasNoErrors();

    $component->set('photo', richUpload('huge.gif', richAnimatedGif(9 * 1024 * 1024)))->call('publish')
        ->assertHasErrors(['photo'])
        ->assertSee('GIFs up to 8 MB');

    $component->set('photo', richUpload('big.jpg', richStill('jpeg').str_repeat("\0", 6 * 1024 * 1024)))->call('publish')
        ->assertHasErrors(['photo'])
        ->assertSee('Photos can be up to 5 MB');
});

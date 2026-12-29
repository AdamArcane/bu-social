<?php

use App\Models\GroupDiscussion;
use bu\Social\Feed\PostInteractions;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Discussion;
use bu\Social\Livewire\Group;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\Post;
use bu\Social\Support\ImageStore;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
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

it('shows a post on Home formatted, and its line breaks kept', function () {
    richPublish($this->user, "line one\nline two with _care_");

    Livewire::actingAs($this->user)->test(Home::class)->assertSeeHtml("line one<br>\nline two with <em>care</em>");
});

it('formats discussions, edits and replies in a group the same way', function () {
    $discussion = GroupDiscussion::query()->create(['community_id' => $this->group->getKey(), 'profile_id' => $this->profile->getKey(), 'title' => 'Wins', 'body' => 'It was **great**']);

    $page = Livewire::actingAs($this->user)->test(Discussion::class, ['group' => $this->group->slug, 'discussion' => (string) $discussion->getKey()])
        ->assertSeeHtml('<strong>great</strong>')
        ->set('reply', 'Me *too*')->call('postReply')
        ->assertSeeHtml('<em>too</em>');

    $page->call('edit')->set('draftBody', 'Now with a [link](https://example.com)')->call('save')
        ->assertSeeHtml('href="https://example.com"');
});

it('lists a discussion in its group, and in the Home feed, as plain words', function () {
    GroupDiscussion::query()->create(['community_id' => $this->group->getKey(), 'profile_id' => $this->profile->getKey(), 'title' => 'Wins', 'body' => "**Bold** start\n\n- a thing"]);

    Livewire::actingAs($this->user)->test(Group::class, ['group' => $this->group->slug])
        ->assertSee('Bold start a thing')->assertDontSee('**Bold**');
    Livewire::actingAs($this->user)->test(Home::class)
        ->assertSee('Bold start a thing')->assertDontSee('**Bold**');
});

it('renders the formatting bar beside every place a post is written', function () {
    Livewire::actingAs($this->user)->test(Composer::class)->assertSeeHtml("x-image-drop=\"'photo'\"")->assertSeeHtml('buFormatBar(')->assertSeeHtml('aria-label="Bold"')->assertSeeHtml('aria-label="Emoji"');
    Livewire::actingAs($this->user)->test(Group::class, ['group' => $this->group->slug])->assertSeeHtml("buFormatBar('draft-body')");
});

it('writes a post in a plain-text contenteditable, which phone keyboards will offer their GIFs to, not a textarea', function () {
    $composer = Livewire::actingAs($this->user)->test(Composer::class);

    $composer->assertSeeHtml('contenteditable="true"')->assertSeeHtml('role="textbox"')->assertSeeHtml('aria-multiline="true"')
        ->assertSeeHtml('aria-label="What would you like to share?"')->assertSeeHtml("x-rich-editor=\"'body'\"")->assertDontSeeHtml('<textarea');

    Livewire::actingAs($this->user)->test(Group::class, ['group' => $this->group->slug])
        ->assertSeeHtml("x-rich-editor=\"'draftBody'\"")->assertDontSeeHtml('<textarea id="draft-body"');
});

it('opens an empty composer with nothing in the editor, so the placeholder shows', function () {
    Livewire::actingAs($this->user)->test(Composer::class)->assertSeeHtml('x-rich-editor="\'body\'"></div>');
});

it('opens a post being edited as formatting, never as the Markdown it is stored as', function () {
    $post = richPublish($this->user, "A **good** day with _care_\n\n- tea\n- toast\n\n> calm\n\n[a link](https://example.com)");

    $composer = Livewire::actingAs($this->user)->test(Composer::class, ['post' => $post->getKey()])
        ->assertSet('body', "A **good** day with _care_\n\n- tea\n- toast\n\n> calm\n\n[a link](https://example.com)");
    $editor = richEditorContent($composer->html());

    expect($editor)->toContain('<strong>good</strong> day with <em>care</em>')->toContain('<li>tea</li>')->toContain('<blockquote>')->toContain('href="https://example.com"')
        ->not->toContain('**')->not->toContain('_care_')->not->toContain('[a link]');
});

it('opens a comment being edited as formatting', function () {
    $post = richPublish($this->user, 'Talk to me');
    app(PostInteractions::class)->comment($this->profile, $post->getKey(), 'First _reaction_', null);
    $comment = Engagement::query()->where('actor_profile_id', $this->profile->getKey())->firstOrFail();

    $page = Livewire::actingAs($this->user)->test(Post::class, ['post' => $post->getKey()])->call('startEditing', $comment->getKey());

    expect(richEditorContent($page->html()))->toContain('First <em>reaction</em>')->not->toContain('_reaction_');
});

it('offers exactly bold, italic, the two lists, a quote and a link, and no heading', function () {
    $html = Livewire::actingAs($this->user)->test(Composer::class)->html();

    foreach (['Bold', 'Italic', 'Bulleted list', 'Numbered list', 'Quote', 'Link'] as $label) {
        expect($html)->toContain('aria-label="'.$label.'"');
    }

    expect($html)->not->toContain('aria-label="Heading"')->toContain('aria-keyshortcuts="Control+K Meta+K"');
    // The bar comes before the text it formats.
    expect(strpos($html, 'role="toolbar"'))->toBeLessThan(strpos($html, 'role="textbox"'));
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

it('still turns a still photo into WebP', function () {
    Livewire::actingAs($this->user)->test(Composer::class)
        ->set('audience', 'private')->set('photo', richUpload('still.png', richStill('png')))->set('photoAlt', 'A still photo')
        ->call('publish')->assertHasNoErrors();

    expect(Publication::query()->sole()->photo_path)->toEndWith('.webp');
});

it('only keeps a GIF as a GIF when the caller asks', function () {
    Storage::fake('public');
    $path = app(ImageStore::class)->store(richUpload('wave.gif', richAnimatedGif()), 'avatars', 'avatar');

    expect($path)->toEndWith('.webp');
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

it('offers one icon-only attachment picker for photos, GIFs and videos', function () {
    $composer = Livewire::actingAs($this->user)->test(Composer::class)
        ->assertSeeHtml('aria-label="Attach a photo or video"')
        ->assertSeeHtml('accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm"')
        ->assertDontSee('Add a GIF from your keyboard');

    expect(substr_count($composer->html(), 'type="file"'))->toBe(1);
});

it('starts a new post collapsed to one entry line that opens the whole composer', function () {
    Livewire::actingAs($this->user)->test(Composer::class)
        ->assertSet('expanded', false)
        ->assertSeeHtml('x-show="! open || recovering"')->assertSeeHtml('x-on:click="focusComposer()"')
        ->assertSeeHtml('x-show="open && ! recovering"')->assertSee('What is on your mind today?');
});

it('opens a post being edited already expanded', function () {
    $post = richPublish($this->user, 'Worth editing');

    Livewire::actingAs($this->user)->test(Composer::class, ['post' => $post->id])->assertSet('expanded', true);
});

it('offers a camera button on supported devices and still has one file input', function () {
    $composer = Livewire::actingAs($this->user)->test(Composer::class)
        ->assertSeeHtml('aria-label="Take a photo"')
        ->assertSeeHtml('x-show="canTakePhoto"')
        ->assertSeeHtml('x-on:click="takePhoto()"');

    expect(substr_count($composer->html(), 'type="file"'))->toBe(1);
});

it('opens the composer with text shared in from another app', function () {
    $this->get('/home?share='.urlencode('Look at this https://example.com'))->assertOk();

    Livewire::withQueryParams(['share' => 'Look at this https://example.com'])
        ->actingAs($this->user)->test(Composer::class)
        ->assertSet('body', 'Look at this https://example.com')
        ->assertSet('expanded', true);
});

it('ignores an empty shared text', function () {
    Livewire::withQueryParams(['share' => '   '])
        ->actingAs($this->user)->test(Composer::class)
        ->assertSet('body', '')
        ->assertSet('expanded', false);
});

it('sets the native status bar style from the theme', function () {
    $this->get('/home')->assertOk()->assertSee('Capacitor.Plugins.StatusBar.setStyle', false);
});

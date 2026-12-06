<?php

use App\Models\GroupDiscussion;
use App\Models\User;
use Coven\Social\Livewire\Composer;
use Coven\Social\Livewire\Home;
use Coven\Social\Livewire\Post;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

function mixedMember(string $name): array
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);

    test()->actingAs($user);

    return [$user, app(GetProfile::class)->forUser($user->getKey())];
}

function mixedPost(User $author, string $body, string $audience = 'public'): Publication
{
    Livewire::actingAs($author)->test(Composer::class)->set('body', $body)->set('audience', $audience)->call('publish')->assertHasNoErrors();

    return Publication::query()->latest('created_at')->latest('id')->firstOrFail();
}

function mixedDiscussion(Community $group, Profile $author, string $title): GroupDiscussion
{
    return GroupDiscussion::query()->create([
        'community_id' => $group->getKey(), 'profile_id' => $author->getKey(),
        'title' => $title, 'body' => 'What helped you this week?',
    ]);
}

beforeEach(function () {
    $this->seed(StarterGroupsSeeder::class);
    $this->group = Community::query()->where('slug', 'small-wins')->firstOrFail();
    $this->other = Community::query()->where('slug', 'after-hours')->firstOrFail();
    [$this->viewerUser, $this->viewer] = mixedMember('Viewer');
    [$this->authorUser, $this->author] = mixedMember('Followed Friend');
    [$this->strangerUser, $this->stranger] = mixedMember('Stranger');

    $this->actingAs($this->viewerUser);
    app(CreateRelationship::class)->follow($this->viewer, $this->author);
    Relationship::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->viewer->getKey(), 'target_profile_id' => $this->author->getKey(), 'relationship_type' => 'friend', 'status' => 'accepted']);
    foreach ([$this->viewer, $this->stranger] as $profile) {
        Membership::query()->create(['community_id' => $this->group->getKey(), 'profile_id' => $profile->getKey(), 'status' => 'active']);
    }
    Membership::query()->create(['community_id' => $this->other->getKey(), 'profile_id' => $this->stranger->getKey(), 'status' => 'active']);
});

it('interleaves followed posts and joined-group discussions, newest first', function () {
    $this->travelTo(now()->subHours(3));
    mixedPost($this->authorUser, 'An older post from a friend');
    $this->travelBack();
    $this->travelTo(now()->subHours(2));
    mixedDiscussion($this->group, $this->stranger, 'A group question');
    mixedDiscussion($this->other, $this->stranger, 'From a group I have not joined');
    $this->travelBack();
    $this->travelTo(now()->subHour());
    mixedPost($this->authorUser, 'A newer post from a friend');
    mixedPost($this->strangerUser, 'A post from someone I do not follow');
    $this->travelBack();

    Livewire::actingAs($this->viewerUser)->test(Home::class)
        ->assertSeeInOrder(['A newer post from a friend', 'Small Wins', 'A group question', 'Open discussion', 'An older post from a friend'])
        ->assertDontSee('From a group I have not joined')
        ->assertDontSee('A post from someone I do not follow')
        ->set('show', 'people')
        ->assertSee('A newer post from a friend')->assertDontSee('A group question')
        ->set('show', 'groups')
        ->assertSee('A group question')->assertDontSee('A newer post from a friend')
        ->set('show', 'nonsense')
        ->assertSet('show', 'all');

    $this->get(route('coven.home', ['show' => 'groups']))->assertOk()->assertSee('A group question')
        ->assertSee(route('coven.groups.show', ['group' => 'small-wins']), false);
});

it('pages through the mixed feed without repeating items', function () {
    config(['coven.feed.page_size' => 2]);
    foreach (range(1, 3) as $i) {
        $this->travelTo(now()->subMinutes(10 - $i));
        mixedPost($this->authorUser, "Friend post {$i}");
        mixedDiscussion($this->group, $this->stranger, "Group talk {$i}");
        $this->travelBack();
    }

    $home = Livewire::actingAs($this->viewerUser)->test(Home::class)
        ->assertSeeInOrder(['Friend post 3', 'Group talk 3'])->assertDontSee('Friend post 2');
    $home->call('loadMore')->assertSeeInOrder(['Friend post 3', 'Group talk 3', 'Friend post 2', 'Group talk 2'])
        ->assertDontSee('Friend post 1')
        ->call('loadMore')->assertSee('Friend post 1')->assertSee('You are all caught up.');
});

it('shows like counts and lets members like from the feed', function () {
    $post = mixedPost($this->authorUser, 'Something worth a thank-you', 'friends');

    Livewire::actingAs($this->viewerUser)->test(Home::class)
        ->call('toggleLike', $post->getKey(), true)
        ->call('toggleLike', $post->getKey(), true)
        ->assertSeeHtml('aria-pressed');

    expect(Engagement::query()->where(['kind' => 'reaction', 'target_id' => $post->getKey()])->count())->toBe(1);

    Livewire::actingAs($this->authorUser)->test(Home::class)->assertSeeHtml('count: 1');

    Livewire::actingAs($this->strangerUser)->test(Home::class)
        ->call('toggleLike', $post->getKey(), true)->assertNotFound();
});

it('opens a post with threaded comments, and old feed links land there', function () {
    $post = mixedPost($this->authorUser, 'Tell me about your week', 'friends');
    $url = route('coven.post', ['post' => $post->getKey()]);

    $page = Livewire::actingAs($this->viewerUser)->test(Post::class, ['post' => $post->getKey()])
        ->set('reply', '   ')->call('postReply')->assertHasErrors('reply')
        ->set('reply', 'It was gentle, thank you')->call('postReply')->assertHasNoErrors()
        ->assertSee('It was gentle, thank you')->assertSee('1 comment');
    $comment = Engagement::query()->where('kind', 'comment')->sole();

    Livewire::actingAs($this->authorUser)->test(Post::class, ['post' => $post->getKey()])
        ->call('replyToComment', $comment->getKey())->assertSee('Replying to Viewer')
        ->set('reply', 'Glad to hear it')->call('postReply')->assertHasNoErrors()
        ->assertSeeInOrder(['It was gentle, thank you', 'Glad to hear it'])->assertSee('2 comments');

    expect(Engagement::query()->where('kind', 'reply')->sole()->target_id)->toBe($comment->getKey());

    $this->get($url)->assertOk()->assertSee('Tell me about your week');
    $this->get(route('filament.app.pages.entries', ['post' => $post->getKey()]))->assertRedirect($url);
    $this->get(route('filament.app.pages.entries'))->assertRedirect(route('coven.home'));

    Livewire::actingAs($this->strangerUser)->test(Post::class, ['post' => $post->getKey()])->assertNotFound();
    $this->get(route('coven.post', ['post' => '00000000-0000-0000-0000-000000000000']))->assertNotFound();
});

it('shares a photo with alt text from the composer', function () {
    Storage::fake('local');
    $photo = UploadedFile::fake()->image('tea.jpg', 800, 600);

    Livewire::actingAs($this->authorUser)->test(Composer::class)
        ->set('audience', 'public')
        ->set('photo', $photo)->call('publish')->assertHasErrors('photoAlt')
        ->set('photoAlt', 'A mug of tea on a windowsill')->call('publish')->assertHasNoErrors()
        ->assertSet('photo', null)->assertDispatched('coven-post-published');

    $post = Publication::query()->sole();
    expect($post->photo_alt)->toBe('A mug of tea on a windowsill');
    Storage::disk('local')->assertExists($post->photo_path);

    Livewire::actingAs($this->viewerUser)->test(Home::class)
        ->assertSeeHtml('alt="A mug of tea on a windowsill"')
        ->assertSeeHtml(route('filament.app.following.photo', ['postId' => $post->getKey()]));
});

it('sends the old Publications page to the home composer', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    $this->get(route('filament.app.pages.publications'))
        ->assertRedirect(route('coven.home', ['compose' => 1]));
});

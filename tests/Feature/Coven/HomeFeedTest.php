<?php

use App\Models\User;
use Coven\Social\Livewire\Composer;
use Coven\Social\Livewire\Home;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Feed\Models\FeedEntry;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;

function covenMember(string $name = 'Robin Ash'): User
{
    return User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
}

function covenProfile(User $user): Profile
{
    test()->actingAs($user);

    return app(GetProfile::class)->forUser($user->id);
}

function covenFollow(Profile $follower, Profile $author, string $status = 'accepted'): void
{
    DB::table('social_graph_relationships')->insert([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $follower->id,
        'target_profile_id' => $author->id,
        'relationship_type' => 'follow',
        'status' => $status,
        'visibility' => 'followers',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function covenShare(User $author, string $body, string $audience = 'public'): Publication
{
    Livewire::actingAs($author)->test(Composer::class)
        ->set('body', $body)
        ->set('audience', $audience)
        ->call('publish')
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertDispatched('coven-post-published');

    return Publication::query()->latest('created_at')->firstOrFail();
}

it('keeps guests out of the home feed', function () {
    $this->get(route('coven.home'))->assertRedirect();
});

it('sends an onboarded member from the dashboard to the Coven home', function () {
    $this->actingAs(covenMember())->get('/dashboard')->assertRedirect(route('coven.home'));
});

it('sends the old app panel home to the Coven home', function () {
    $this->actingAs(covenMember())->get(route('filament.app.pages.home-feed'))->assertRedirect(route('coven.home'));
});

it('offers one navigation: home, groups and people, plus notifications and messages', function () {
    $this->actingAs(covenMember())
        ->get(route('coven.home'))
        ->assertOk()
        ->assertSeeInOrder([route('coven.home'), route('coven.groups'), route('coven.people')], false)
        ->assertSee(route('filament.app.pages.notifications'), false)
        ->assertSee(route('filament.app.pages.conversations'), false)
        ->assertDontSee('href="'.route('filament.app.pages.home-feed').'"', false)
        ->assertDontSee('Community');
});

it('uses the same destinations on the remaining app pages', function () {
    $this->actingAs(covenMember())
        ->get(route('filament.app.pages.notifications'))
        ->assertOk()
        ->assertSeeInOrder([route('coven.home'), route('coven.groups'), route('coven.people')], false)
        ->assertDontSee('href="'.route('filament.app.pages.home-feed').'"', false);
});

it('renders the shell with the configured brand name', function () {
    config(['coven.brand.name' => 'Harbour']);

    $this->actingAs(covenMember())
        ->get(route('coven.home'))
        ->assertOk()
        ->assertSee('Harbour')
        ->assertSee('A quiet start');
});

it('publishes a post and shows it to its author straight away', function () {
    $author = covenMember();
    $publication = covenShare($author, 'Went for a long walk by the sea today.');

    expect($publication->state)->toBe('published');

    Livewire::actingAs($author)->test(Home::class)
        ->assertSee('Went for a long walk by the sea today.');
});

it('rejects an empty post', function () {
    Livewire::actingAs(covenMember())->test(Composer::class)
        ->set('body', '   ')
        ->call('publish')
        ->assertHasErrors(['body' => 'required']);

    expect(Publication::query()->count())->toBe(0);
});

it('fans a post out to accepted followers only', function () {
    $author = covenMember('Author');
    $follower = covenMember('Follower');
    $pending = covenMember('Pending');
    $stranger = covenMember('Stranger');

    $authorProfile = covenProfile($author);
    covenFollow(covenProfile($follower), $authorProfile);
    covenFollow(covenProfile($pending), $authorProfile, 'pending');
    covenProfile($stranger);

    $publication = covenShare($author, 'Small wins count.');

    $viewers = FeedEntry::query()->where('item_id', $publication->id)->pluck('viewer_profile_id');

    expect($viewers->all())->toEqualCanonicalizing([
        $authorProfile->id,
        Profile::query()->where('user_id', $follower->id)->value('id'),
    ]);

    Livewire::actingAs($stranger)->test(Home::class)->assertDontSee('Small wins count.');
    Livewire::actingAs($follower)->test(Home::class)->assertSee('Small wins count.');
});

it('keeps a private post to its author', function () {
    $author = covenMember('Author');
    $follower = covenMember('Follower');
    covenFollow(covenProfile($follower), covenProfile($author));

    $publication = covenShare($author, 'Just a note to myself.', 'private');

    expect(FeedEntry::query()->where('item_id', $publication->id)->count())->toBe(1);
});

it('does not fan out to a follower the author has blocked', function () {
    $author = covenMember('Author');
    $follower = covenMember('Follower');
    $authorProfile = covenProfile($author);
    $followerProfile = covenProfile($follower);
    covenFollow($followerProfile, $authorProfile);

    DB::table('social_profile_blocks')->insert([
        'blocker_profile_id' => $authorProfile->id,
        'blocked_profile_id' => $followerProfile->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $publication = covenShare($author, 'Not for everyone.');

    expect(FeedEntry::query()->where('item_id', $publication->id)->where('viewer_profile_id', $followerProfile->id)->exists())->toBeFalse();
});

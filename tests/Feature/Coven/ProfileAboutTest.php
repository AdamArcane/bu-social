<?php

use bu\Social\Livewire\EditProfile;
use bu\Social\Livewire\MemberProfile;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Closeness;
use bu\Social\Privacy\Level;
use bu\Social\Profile\ProfileAbout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

function aboutMember(string $name, string $handle): Profile
{
    $profile = app(ProfileRepository::class)->forUser(buMember($name)->getKey());
    $profile->update(['handle' => $handle, 'visibility' => 'public']);

    return $profile->refresh();
}

function aboutFriends(Profile $a, Profile $b): void
{
    Relationship::query()->create([
        'id' => (string) Str::uuid(), 'source_profile_id' => $a->getKey(), 'target_profile_id' => $b->getKey(),
        'relationship_type' => 'friend', 'status' => 'accepted',
    ]);
    app(Closeness::class)->flush();
}

/** @param array<string, mixed> $values @param array<string, string> $levels */
function aboutSave(Profile $profile, array $values, array $levels): void
{
    test()->actingAs($profile->user);
    app(ProfileAbout::class)->save($profile, $values, $levels);
}

/** Every field filled in, each shared at the level the test is about. */
function aboutFill(Profile $profile): void
{
    aboutSave($profile, [
        'pronouns' => 'they/them',
        'reason' => 'healing',
        'seeking' => 'a-group',
        'location' => 'Oregon, USA',
        'interests' => ['Tarot', 'Gardening', 'Long walks'],
        'sayHi' => 'My neighbour’s cat sat on my lap.',
    ], [
        'pronouns' => 'public',
        'reason' => 'public',
        'seeking' => 'circle',
        'location' => 'friends',
        'interests' => 'friends_friends',
        'sayHi' => 'friends_friends',
    ]);
}

beforeEach(function () {
    $this->owner = aboutMember('Owen Fern', 'owen_fern');
    $this->viewer = aboutMember('Vera Moss', 'vera_moss');
    aboutFill($this->owner);
    $this->url = route('bu.profile', ['handle' => 'owen_fern']);
});

describe('saving', function () {
    beforeEach(function () {
        $this->member = aboutMember('Amber Lee', 'amber_lee');
        $this->actingAs($this->member->user);
    });

    it('shows nothing chosen on a fresh profile, with the field defaults as audiences', function () {
        Livewire::test(EditProfile::class)
            ->assertSet('about.pronouns', '')
            ->assertSet('about.interests', [])
            ->assertSet('about.levels.location', 'friends')
            ->assertSet('about.levels.seeking', 'friends')
            ->assertSet('about.levels.pronouns', 'friends_friends')
            ->assertSee('Who sees Where you are')
            ->assertSee('Friends of friends');
    });

    it('saves every detail with its own audience, location as free text', function () {
        Livewire::test(EditProfile::class)
            ->set('about.pronouns', '  she/her  ')
            ->set('about.reason', 'belonging')
            ->set('about.seeking', 'someone-to-talk-to')
            ->set('about.location', 'Somewhere between Lisbon and the sea')
            ->set('about.interests', ['Poetry', ' Baking ', 'poetry', 'Birds'])
            ->set('about.sayHi', 'A good cup of tea.')
            ->set('about.levels.location', 'circle')
            ->set('about.levels.sayHi', 'public')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('about.interests', ['Poetry', 'Baking', 'Birds']);

        $about = app(ProfileAbout::class);
        $profile = $this->member->refresh();

        expect($about->values($profile))->toBe([
            'pronouns' => 'she/her', 'reason' => 'belonging', 'seeking' => 'someone-to-talk-to',
            'location' => 'Somewhere between Lisbon and the sea', 'interests' => ['Poetry', 'Baking', 'Birds'], 'sayHi' => 'A good cup of tea.',
        ])->and($about->levels($profile)['location'])->toBe(Level::Circle)
            ->and($about->levels($profile)['sayHi'])->toBe(Level::Everyone)
            ->and($about->levels($profile)['pronouns'])->toBe(Level::FriendsOfFriends);
    });

    it('keeps other profile attributes and leaves the details empty when nothing is entered', function () {
        $this->member->update(['attributes' => ['cover' => 'covers/x.jpg']]);

        Livewire::test(EditProfile::class)->call('save')->assertHasNoErrors();

        $profile = $this->member->refresh();
        expect($profile->attributes['cover'])->toBe('covers/x.jpg')
            ->and(app(ProfileAbout::class)->values($profile)['interests'])->toBe([]);
    });

    it('asks for three to five interests, or none', function (array $interests, bool $valid) {
        $test = Livewire::test(EditProfile::class)->set('about.interests', $interests)->call('save');

        $valid ? $test->assertHasNoErrors() : $test->assertHasErrors('about.interests');
    })->with([
        'none' => [[], true],
        'two' => [['a', 'b'], false],
        'three' => [['a', 'b', 'c'], true],
        'five' => [['a', 'b', 'c', 'd', 'e'], true],
        'six' => [['a', 'b', 'c', 'd', 'e', 'f'], false],
    ]);

    it('refuses long text, an unknown choice and an unknown audience', function () {
        Livewire::test(EditProfile::class)
            ->set('about.pronouns', str_repeat('x', 41))
            ->set('about.location', str_repeat('x', 81))
            ->set('about.sayHi', str_repeat('x', 281))
            ->set('about.interests', ['ok', 'fine', str_repeat('x', 25)])
            ->set('about.reason', 'money')
            ->set('about.seeking', 'money')
            ->set('about.levels.location', 'private')
            ->call('save')
            ->assertHasErrors(['about.pronouns', 'about.location', 'about.sayHi', 'about.interests.2', 'about.reason', 'about.seeking', 'about.levels.location']);
    });

    it('can clear a choice', function () {
        Livewire::test(EditProfile::class)->set('about.reason', 'healing')->call('save')
            ->call('$set', 'about.reason', '')->call('save')->assertSet('about.reason', '');

        expect(app(ProfileAbout::class)->values($this->member->refresh())['reason'])->toBe('');
    });
});

describe('who sees what', function () {
    $see = ['they/them', 'Healing', 'Oregon, USA', 'A group', 'Tarot', 'My neighbour’s cat'];

    it('shows a stranger only what is shared with everyone', function () use ($see) {
        $this->actingAs($this->viewer->user)->get($this->url)->assertOk()
            ->assertSee($see[0])->assertSee($see[1])
            ->assertDontSee($see[2])->assertDontSee($see[3])->assertDontSee($see[4])->assertDontSee($see[5]);
    });

    it('adds friends-of-friends details for a friend of a friend', function () use ($see) {
        $mutual = aboutMember('Mo Tide', 'mo_tide');
        aboutFriends($this->owner, $mutual);
        aboutFriends($mutual, $this->viewer);

        $this->actingAs($this->viewer->user)->get($this->url)->assertOk()
            ->assertSee($see[0])->assertSee($see[4])->assertSee($see[5])
            ->assertDontSee($see[2])->assertDontSee($see[3]);
    });

    it('adds location for a friend, but not the Circle-only detail', function () use ($see) {
        aboutFriends($this->owner, $this->viewer);

        $this->actingAs($this->viewer->user)->get($this->url)->assertOk()
            ->assertSee($see[2])->assertSee($see[4])->assertDontSee($see[3]);
    });

    it('shows everything to someone in their Circle', function () use ($see) {
        aboutFriends($this->owner, $this->viewer);
        app(Circle::class)->add($this->owner, $this->viewer);

        $page = $this->actingAs($this->viewer->user)->get($this->url)->assertOk();
        foreach ($see as $text) {
            $page->assertSee($text);
        }
    });

    it('shows the owner everything, labelled with who sees it', function () use ($see) {
        $page = $this->actingAs($this->owner->user)->get($this->url)->assertOk()
            ->assertSee('Seen by Circle')->assertSee('Seen by Friends of friends')->assertSee('Seen by Everyone');
        foreach ($see as $text) {
            $page->assertSee($text);
        }
    });

    it('does not label details for other people', function () {
        $this->actingAs($this->viewer->user)->get($this->url)->assertDontSee('Seen by');
    });

    it('offers the owner a way in when nothing is filled in, and shows others nothing', function () {
        aboutSave($this->owner, [
            'pronouns' => '', 'reason' => '', 'seeking' => '', 'location' => '', 'interests' => [], 'sayHi' => '',
        ], ['pronouns' => 'public', 'reason' => 'public', 'seeking' => 'public', 'location' => 'public', 'interests' => 'public', 'sayHi' => 'public']);

        $this->actingAs($this->owner->user)->get($this->url)->assertSee('Add details');
        $this->actingAs($this->viewer->user)->get($this->url)->assertOk()->assertDontSee('Add details')->assertDontSee('Interests');
    });

    it('hides everything when the profile itself is not visible to the viewer', function () {
        $this->owner->update(['visibility' => 'circle']);

        $this->actingAs($this->viewer->user)->get($this->url)->assertOk()->assertDontSee('they/them');
    });

    it('gives a blocked viewer no profile at all', function () {
        DB::table('social_profile_blocks')->insert(['blocker_profile_id' => $this->owner->getKey(), 'blocked_profile_id' => $this->viewer->getKey(), 'created_at' => now(), 'updated_at' => now()]);
        app(Closeness::class)->flush();

        $this->actingAs($this->viewer->user)->get($this->url)->assertNotFound();
        expect(app(ProfileAbout::class)->visibleTo($this->viewer, $this->owner))->toBe([]);
    });

    it('renders on the profile component too', function () {
        Livewire::actingAs($this->viewer->user)->test(MemberProfile::class, ['handle' => 'owen_fern'])->assertSee('they/them');
    });
});

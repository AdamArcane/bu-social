<?php

use App\Models\User;
use bu\Social\Groups\GroupModeration;
use bu\Social\Livewire\Group;
use bu\Social\Livewire\Privacy;
use bu\Social\Livewire\Search;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Closeness;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacySettings;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function searchPerson(string $name, string $handle, string $visibility = 'public'): Profile
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => $visibility]);

    return $profile;
}

function searchFriends(Profile $a, Profile $b): void
{
    Relationship::query()->create([
        'id' => (string) Str::uuid(), 'source_profile_id' => $a->getKey(), 'target_profile_id' => $b->getKey(),
        'relationship_type' => 'friend', 'status' => 'accepted',
    ]);
    app(Closeness::class)->flush();
}

function searchGroup(string $name, string $visibility = 'public'): Community
{
    $owner = searchPerson('Owner '.Str::random(6), 'owner'.Str::lower(Str::random(6)));
    $group = new Community();
    $group->forceFill(['id' => (string) Str::uuid(), 'owner_profile_id' => $owner->getKey(), 'name' => $name, 'slug' => Str::slug($name), 'description' => 'A room.', 'visibility' => $visibility, 'managed' => true])->save();

    return $group;
}

it('is in the shell for members', function () {
    $this->actingAs(buMember())->get(route('bu.home'))->assertOk()->assertSee('Search people and groups');
});

it('asks for two characters before searching', function () {
    searchPerson('Rowan Moon', 'rowan');
    $this->actingAs(buMember());

    Livewire::test(Search::class)
        ->set('query', 'r')->assertSee('Keep typing')->assertDontSee('Rowan Moon')
        ->set('query', '@r')->assertSee('Keep typing')
        ->set('query', 'ro')->assertSee('Rowan Moon');
});

it('finds people by name or handle, and groups by name, with links', function () {
    $rowan = searchPerson('Rowan Moon', 'silver_fern');
    searchGroup('Rowan Readers');
    $this->actingAs(buMember());

    Livewire::test(Search::class, ['variant' => 'sheet'])
        ->set('query', 'ROWAN')
        ->assertSee('Rowan Moon')->assertSee('Rowan Readers')
        ->assertSee(route('bu.profile', ['handle' => $rowan->handle]), false)
        ->assertSee(route('bu.groups.show', ['group' => 'rowan-readers']), false)
        ->set('query', 'silver_')->assertSee('Rowan Moon')->assertDontSee('Rowan Readers')
        ->set('query', '@silver')->assertSee('Rowan Moon');
});

it('does not search handles for groups when the query starts with @', function () {
    searchGroup('Fernhill');
    $this->actingAs(buMember());

    Livewire::test(Search::class)->set('query', '@fernhill')->assertDontSee('Fernhill')->assertSee('No one and no group');
});

it('says so plainly when nothing matches, and for a query that is too long', function () {
    $this->actingAs(buMember());

    Livewire::test(Search::class)
        ->set('query', 'zzzz')->assertSee('No one and no group by that name')
        ->set('query', str_repeat('a', 101))->assertSee('Keep typing');
});

it('hides blocked and suspended people', function () {
    $viewer = searchPerson('Viewer', 'viewer');
    $blocked = searchPerson('Rowan Blocked', 'rowan_blocked');
    searchPerson('Rowan Suspended', 'rowan_suspended')->update(['lifecycle_state' => 'suspended']);
    searchPerson('Rowan Friends', 'rowan_friends', 'friends');
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $blocked->getKey(), 'target_profile_id' => $viewer->getKey()]);
    $this->actingAs($viewer->user);

    Livewire::test(Search::class)->set('query', 'Rowan')
        ->assertSee('Rowan Friends')->assertDontSee('Rowan Blocked')->assertDontSee('Rowan Suspended');
});

it('offers more people when there are more than a few', function () {
    foreach (range(1, 6) as $number) {
        searchPerson('Sage '.$number, 'sage'.$number);
    }
    $this->actingAs(buMember());

    Livewire::test(Search::class)->set('query', 'Sage')->assertSee('See more people')
        ->assertSee(route('bu.people', ['q' => 'Sage']), false);
});

it('shows a private group only to its members and to site administrators', function () {
    $group = searchGroup('Night Owls', 'private');
    $member = searchPerson('Member One', 'memberone');
    Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $member->getKey(), 'role' => 'member', 'status' => 'active']);
    $pending = searchPerson('Pending One', 'pendingone');
    Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $pending->getKey(), 'role' => 'member', 'status' => 'pending']);
    $admin = buMember('Site Admin');
    config(['app.admin_emails' => [$admin->email]]);

    $this->actingAs(buMember('Stranger'));
    Livewire::test(Search::class)->set('query', 'Night')->assertDontSee('Night Owls')->assertSee('No one and no group');

    $this->actingAs($pending->user);
    Livewire::test(Search::class)->set('query', 'Night')->assertDontSee('Night Owls');

    $this->actingAs($member->user);
    Livewire::test(Search::class)->set('query', 'Night')->assertSee('Night Owls')->assertSee('Private');

    $this->actingAs($admin);
    Livewire::test(Search::class)->set('query', 'Night')->assertSee('Night Owls');
});

it('treats percent and underscore as plain characters', function () {
    searchGroup('Plain Room');
    $this->actingAs(buMember());

    Livewire::test(Search::class)->set('query', '%%')->assertDontSee('Plain Room')->assertSee('No one and no group');
});

it('lets a member choose who can find them, defaulting to everyone', function () {
    $rowan = searchPerson('Rowan Moon', 'rowan');
    $settings = app(PrivacySettings::class);
    expect($settings->searchLevel($rowan))->toBe(Level::Everyone);

    $this->actingAs($rowan->user);
    Livewire::test(Privacy::class)->assertSet('searchLevel', 'public')->assertSee('Who can find you in search')
        ->set('searchLevel', 'friends')->assertSet('searchLevel', 'friends')
        ->set('postDefault', 'circle')->set('searchLevel', 'friends_friends');

    expect($settings->searchLevel($rowan))->toBe(Level::FriendsOfFriends)->and($settings->postDefault($rowan))->toBe(Level::Circle);
    Livewire::test(Privacy::class)->set('searchLevel', 'circle')->assertStatus(422);
    expect(fn () => $settings->setSearchLevel($rowan, Level::Circle))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $settings->setSearchLevel($rowan, Level::OnlyMe))->toThrow(InvalidArgumentException::class);
});

it('keeps a member out of search for people outside the level they chose', function () {
    $rowan = searchPerson('Rowan Moon', 'rowan');
    $circled = searchPerson('Circled Viewer', 'circled');
    $friend = searchPerson('Friend Viewer', 'friendv');
    $friendOfFriend = searchPerson('Fof Viewer', 'fofv');
    $stranger = searchPerson('Stranger Viewer', 'strangerv');
    app(Circle::class)->add($rowan, $circled);
    searchFriends($rowan, $friend);
    searchFriends($friend, $friendOfFriend);
    $settings = app(PrivacySettings::class);

    $sees = function (Profile $viewer) {
        $this->actingAs($viewer->user);

        return Livewire::test(Search::class)->set('query', 'Rowan');
    };

    $settings->setSearchLevel($rowan, Level::Everyone);
    $sees($stranger)->assertSee('Rowan Moon');

    $settings->setSearchLevel($rowan, Level::FriendsOfFriends);
    $sees($stranger)->assertDontSee('Rowan Moon')->assertSee('No one and no group');
    $sees($friendOfFriend)->assertSee('Rowan Moon');

    $settings->setSearchLevel($rowan, Level::Friends);
    $sees($friendOfFriend)->assertDontSee('Rowan Moon');
    $sees($friend)->assertSee('Rowan Moon');
    $sees($circled)->assertSee('Rowan Moon');
    $sees($rowan)->assertSee('Rowan Moon');

    $this->actingAs($stranger->user)->get(route('bu.people', ['q' => 'Rowan']))->assertOk()->assertDontSee('Rowan Moon');
    $this->get(route('bu.profile', ['handle' => 'rowan']))->assertOk();
});

it('lets a moderator unlist a public group from search, and members still find it', function () {
    $group = searchGroup('Garden Chat');
    $mod = searchPerson('Group Mod', 'groupmod');
    Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $mod->getKey(), 'role' => 'moderator', 'status' => 'active']);
    $member = searchPerson('Plain Member', 'plainmember');
    Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $member->getKey(), 'role' => 'member', 'status' => 'active']);

    $this->actingAs(buMember('Stranger'));
    Livewire::test(Search::class)->set('query', 'Garden')->assertSee('Garden Chat');

    $this->actingAs($mod->user);
    Livewire::test(Group::class, ['group' => $group->slug])->assertSet('listedInSearch', true)->set('tab', 'settings')
        ->assertSee('Show in search')->set('listedInSearch', false);
    expect((bool) $group->refresh()->listed_in_search)->toBeFalse();

    $this->actingAs(buMember('Stranger Two'));
    Livewire::test(Search::class)->set('query', 'Garden')->assertDontSee('Garden Chat');
    $this->actingAs($member->user);
    Livewire::test(Search::class)->set('query', 'Garden')->assertSee('Garden Chat');
    Livewire::test(Group::class, ['group' => $group->slug])->assertSet('listedInSearch', false);
});

it('does not let a plain member or stranger change a group search setting', function () {
    $group = searchGroup('Garden Chat');
    $member = searchPerson('Plain Member', 'plainmember');
    Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $member->getKey(), 'role' => 'member', 'status' => 'active']);

    $this->actingAs($member->user);
    expect(fn () => app(GroupModeration::class)->setListedInSearch($member->user, $group, false))->toThrow(HttpException::class);
    expect((bool) $group->refresh()->listed_in_search)->toBeTrue();
});

it('says a private group is never in search on its settings tab', function () {
    $group = searchGroup('Night Owls', 'private');
    $mod = searchPerson('Group Mod', 'groupmod');
    Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $mod->getKey(), 'role' => 'moderator', 'status' => 'active']);

    $this->actingAs($mod->user);
    Livewire::test(Group::class, ['group' => $group->slug])->set('tab', 'settings')
        ->assertSee('only its members and site administrators ever find it')->assertDontSee('Show in search');
});

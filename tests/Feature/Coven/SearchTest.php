<?php

use App\Models\User;
use bu\Social\Livewire\Search;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Livewire\Livewire;

function searchPerson(string $name, string $handle, string $visibility = 'public'): Profile
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => $visibility]);

    return $profile;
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

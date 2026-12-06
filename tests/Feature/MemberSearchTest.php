<?php

use App\Models\User;
use Coven\Social\Livewire\People;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

function createSearchProfile(string $name, string $handle, string $visibility = 'public'): Profile
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => $visibility]);

    return $profile;
}

it('finds members by partial display name or handle and links to their profiles', function () {
    $member = createSearchProfile('Rowan Moon', 'silver_fern');
    createSearchProfile('Cedar Star', 'silverxfern');

    $url = route('coven.people');
    $profileUrl = route('filament.app.pages.member-profile', ['profileId' => $member->getKey()]);
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));
    $this->get($url)->assertOk()->assertDontSee('Rowan Moon');

    $this->get(route('coven.people', ['q' => 'wAN mo']))
        ->assertOk()->assertSee('Rowan Moon')->assertSee($profileUrl, false)->assertDontSee($member->user->email);
    $this->get(route('coven.people', ['q' => '@SILVER_']))
        ->assertOk()->assertSee('Rowan Moon')->assertDontSee('Cedar Star');
    $this->get(route('coven.people', ['q' => '%']))
        ->assertOk()->assertSee('No one by that name yet');
});

it('filters results by profile visibility, accepted follows, and blocks', function () {
    $viewer = createSearchProfile('Viewer', 'viewer');
    $followerProfile = createSearchProfile('Rowan Followers', 'rowan_followers', 'followers');
    createSearchProfile('Rowan Private', 'rowan_private', 'private');
    $blocked = createSearchProfile('Rowan Blocked', 'rowan_blocked');
    $suspended = createSearchProfile('Rowan Suspended', 'rowan_suspended');
    $suspended->update(['lifecycle_state' => 'suspended']);

    Block::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $blocked->getKey(),
        'target_profile_id' => $viewer->getKey(),
    ]);
    $follow = Relationship::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $viewer->getKey(),
        'target_profile_id' => $followerProfile->getKey(),
        'relationship_type' => 'follow',
        'status' => 'pending',
    ]);

    $url = route('coven.people', ['q' => 'Rowan']);
    $this->actingAs($viewer->user)->get($url)->assertOk()->assertSee('No one by that name yet');
    $follow->update(['status' => 'accepted']);
    $this->get($url)->assertSee('Rowan Followers')->assertDontSee('Rowan Private')
        ->assertDontSee('Rowan Blocked')->assertDontSee('Rowan Suspended');
});

it('starts a new search from the first batch of results', function () {
    createSearchProfile('Rowan Moon', 'rowan');
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    Livewire::withQueryParams(['q' => 'fern'])->test(People::class)
        ->call('loadMore')
        ->set('query', 'Rowan')
        ->assertSet('limit', 15)
        ->assertSee('Rowan Moon');
});

it('sends the old app search to People, keeping the query', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    $this->get(route('filament.app.pages.member-search'))->assertRedirect(route('coven.people'));
    $this->get(route('filament.app.pages.member-search', ['q' => ' Rowan ']))->assertRedirect(route('coven.people', ['q' => 'Rowan']));
});

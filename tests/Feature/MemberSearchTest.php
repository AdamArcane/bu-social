<?php

use App\Models\User;
use bu\Social\Livewire\People;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacySettings;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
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

    $url = route('bu.people');
    $profileUrl = route('bu.profile', ['handle' => $member->handle]);
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));
    $this->get($url)->assertOk()->assertSee('Suggested for you');

    $this->get(route('bu.people', ['q' => 'wAN mo']))
        ->assertOk()->assertSee('Rowan Moon')->assertSee($profileUrl, false)->assertDontSee($member->user->email);
    $this->get(route('bu.people', ['q' => '@SILVER_']))
        ->assertOk()->assertSee('Rowan Moon')->assertDontSee('Cedar Star');
    $this->get(route('bu.people', ['q' => '%']))
        ->assertOk()->assertSee('No one by that name yet');
});

it('finds people whatever their profile level, but not blocked or suspended ones', function () {
    $viewer = createSearchProfile('Viewer', 'viewer');
    createSearchProfile('Rowan Friends', 'rowan_friends', 'friends');
    createSearchProfile('Rowan Private', 'rowan_private', 'circle');
    $blocked = createSearchProfile('Rowan Blocked', 'rowan_blocked');
    $suspended = createSearchProfile('Rowan Suspended', 'rowan_suspended');
    $suspended->update(['lifecycle_state' => 'suspended']);

    Block::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $blocked->getKey(),
        'target_profile_id' => $viewer->getKey(),
    ]);

    $url = route('bu.people', ['q' => 'Rowan']);
    $this->actingAs($viewer->user)->get($url)->assertOk()
        ->assertSee('Rowan Friends')->assertSee('Rowan Private')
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

    $this->get(route('filament.app.pages.member-search'))->assertRedirect(route('bu.people'));
    $this->get(route('filament.app.pages.member-search', ['q' => ' Rowan ']))->assertRedirect(route('bu.people', ['q' => 'Rowan']));
});

it('suggests up to ten people when nothing is typed, and keeps to the visibility rules', function () {
    $viewer = createSearchProfile('Viewer', 'viewer');
    foreach (range(1, 11) as $number) {
        createSearchProfile('Sample Person '.$number, 'sample'.$number);
    }
    $hiding = createSearchProfile('Hidden Person', 'hidden_person');
    app(PrivacySettings::class)->setSearchLevel($hiding, Level::Friends);
    createSearchProfile('Friends Only', 'friends_only', 'friends');

    $suggested = Livewire::actingAs($viewer->user)->test(People::class)
        ->assertSee('Suggested for you')
        ->assertDontSee('Hidden Person')
        ->assertDontSee('Friends Only')
        ->assertDontSee('Looking for someone?')
        ->viewData('people');

    expect($suggested)->toHaveCount(10);
});

it('replaces the suggestions with search results once something is typed', function () {
    $viewer = createSearchProfile('Viewer', 'viewer');
    createSearchProfile('Rowan Moon', 'rowan');
    createSearchProfile('Cedar Star', 'cedar');

    Livewire::actingAs($viewer->user)->test(People::class)
        ->assertSee('Suggested for you')->assertSee('Cedar Star')
        ->set('query', 'Rowan')
        ->assertDontSee('Suggested for you')->assertSee('Rowan Moon')->assertDontSee('Cedar Star');
});

it('shows the invitation to search when there is no one to suggest', function () {
    $viewer = createSearchProfile('Viewer', 'viewer');

    Livewire::actingAs($viewer->user)->test(People::class)
        ->assertDontSee('Suggested for you')->assertSee('Looking for someone?');
});

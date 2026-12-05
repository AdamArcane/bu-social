<?php

use App\Filament\App\Pages\MemberSearch;
use App\Models\User;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

function createSearchProfile(string $name, string $handle, string $visibility = 'public'): Profile
{
    $user = User::factory()->create(['name' => $name]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => $visibility]);

    return $profile;
}

it('finds members by partial display name or handle and links to their profiles', function () {
    $member = createSearchProfile('Rowan Moon', 'silver_fern');
    createSearchProfile('Cedar Star', 'silverxfern');

    $url = route('filament.app.pages.member-search');
    $profileUrl = route('filament.app.pages.member-profile', ['profileId' => $member->getKey()]);
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create());
    $this->get($url)->assertOk()->assertDontSee('Rowan Moon');

    $this->get(route('filament.app.pages.member-search', ['q' => 'wAN mo']))
        ->assertOk()->assertSee('Rowan Moon')->assertSee($profileUrl)->assertDontSee($member->user->email);
    $this->get(route('filament.app.pages.member-search', ['q' => '@SILVER_']))
        ->assertOk()->assertSee('Rowan Moon')->assertDontSee('Cedar Star');
    $this->get(route('filament.app.pages.member-search', ['q' => '%']))
        ->assertOk()->assertSee('No matching members found.');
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

    $url = route('filament.app.pages.member-search', ['q' => 'Rowan']);
    $this->actingAs($viewer->user)->get($url)->assertOk()->assertSee('No matching members found.');
    $follow->update(['status' => 'accepted']);
    $this->get($url)->assertSee('Rowan Followers')->assertDontSee('Rowan Private')
        ->assertDontSee('Rowan Blocked')->assertDontSee('Rowan Suspended');
});

it('returns to the first page when a new search is submitted', function () {
    createSearchProfile('Rowan Moon', 'rowan');
    $this->actingAs(User::factory()->create());

    Livewire::withQueryParams(['page' => 2, 'q' => 'fern'])->test(MemberSearch::class)
        ->set('query', '  Rowan  ')
        ->call('search')
        ->assertSet('query', 'Rowan')
        ->assertSet('paginators.page', 1)
        ->assertSee('Rowan Moon');
});

<?php

use App\Models\User;
use bu\Social\Livewire\People;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Livewire\Livewire;

function BU_person(string $name, string $handle, string $visibility = 'public', ?string $bio = null): Profile
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => $visibility, 'bio' => $bio]);

    return $profile;
}

it('asks guests to sign in', function () {
    $this->get(route('bu.people'))->assertRedirect(route('login'));
});

it('opens with a gentle prompt before anything is searched', function () {
    $this->actingAs(buMember())
        ->get(route('bu.people'))
        ->assertOk()
        ->assertSee('Looking for someone?')
        ->assertSee(route('bu.people'), false);
});

it('finds people by name or handle and links to their profile', function () {
    $rowan = BU_person('Rowan Moon', 'silver_fern', bio: 'Gardener, slow walker, tea enthusiast.');
    BU_person('Cedar Star', 'silverxfern');
    $this->actingAs(buMember());

    Livewire::test(People::class)
        ->set('query', 'wAN mo')
        ->assertSee('Rowan Moon')
        ->assertSee('@silver_fern')
        ->assertSee('Gardener, slow walker, tea enthusiast.')
        ->assertSee(route('bu.profile', ['handle' => $rowan->handle]), false)
        ->assertDontSee('Cedar Star')
        ->assertDontSee($rowan->user->email)
        ->set('query', '@SILVER_')
        ->assertSee('Rowan Moon')
        ->assertDontSee('Cedar Star');
});

it('reads the query from the address bar', function () {
    BU_person('Rowan Moon', 'silver_fern');

    $this->actingAs(buMember())
        ->get(route('bu.people', ['q' => 'rowan']))
        ->assertOk()
        ->assertSee('Rowan Moon');
});

it('says so kindly when nobody matches, and treats wildcards literally', function () {
    BU_person('Rowan Moon', 'silver_fern');
    $this->actingAs(buMember());

    Livewire::test(People::class)
        ->set('query', '%')
        ->assertSee('No one by that name yet')
        ->assertDontSee('Rowan Moon');
});

it('flags a query that is too long', function () {
    $this->actingAs(buMember());

    Livewire::test(People::class)
        ->set('query', str_repeat('a', 101))
        ->assertSee('Try 100 characters or fewer.')
        ->assertDontSee('Looking for someone?');
});

it('finds people whatever their profile level, without showing a bio they keep close, and hides blocked people', function () {
    BU_person('Private Pine', 'private_pine', 'circle', 'Only for my closest people.');
    $blocker = BU_person('Blocking Birch', 'blocking_birch');
    BU_person('Open Oak', 'open_oak');
    $viewer = buMember();
    $this->actingAs($viewer);
    $viewerProfile = app(ProfileRepository::class)->forUser($viewer->getKey());
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $blocker->getKey(), 'target_profile_id' => $viewerProfile->getKey()]);

    Livewire::test(People::class)
        ->set('query', 'o')
        ->assertSee('Open Oak')
        ->assertDontSee('Blocking Birch')
        ->set('query', 'pine')
        ->assertSee('Private Pine')
        ->assertDontSee('Only for my closest people.');
});

it('shows more people on request', function () {
    foreach (range(1, 17) as $n) {
        BU_person('Willow '.$n, sprintf('willow_%02d', $n));
    }
    $this->actingAs(buMember());

    Livewire::test(People::class)
        ->set('query', 'willow')
        ->assertSee('@willow_15')
        ->assertDontSee('@willow_16')
        ->assertSee('Show more people')
        ->call('loadMore')
        ->assertSee('@willow_17')
        ->assertDontSee('Show more people');
});

it('puts People in the shell navigation', function () {
    $this->actingAs(buMember())
        ->get(route('bu.home'))
        ->assertOk()
        ->assertSee(route('bu.people'), false);
});

<?php

use App\Models\User;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\People;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacySettings;
use bu\Social\Safety\Mutes;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Livewire\Livewire;

function BU_newcomer(string $name, string $handle, $joined = null, string $visibility = 'public'): Profile
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => $joined ?? now()]);
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => $visibility]);

    return $profile;
}

it('welcomes recent joiners on Home with a link to say hi', function () {
    $rowan = BU_newcomer('Rowan Moon', 'rowan_moon');
    BU_newcomer('Old Hand', 'old_hand', now()->subDays(30));
    $this->actingAs(buMember());

    Livewire::test(Home::class)
        ->assertSee('New here')
        ->assertSee('Rowan Moon')
        ->assertSee('Say hi')
        ->assertSee(route('bu.profile', ['handle' => $rowan->handle]), false)
        ->assertDontSee('Old Hand');
});

it('says nothing when nobody is new, and never lists the viewer', function () {
    BU_newcomer('Old Hand', 'old_hand', now()->subDays(30));
    $this->actingAs(buMember('Robin Ash'));

    Livewire::test(Home::class)->assertDontSee('New here');
});

it('follows the window and limit in config', function () {
    config(['bu.welcome.window_days' => 2, 'bu.welcome.home_limit' => 1]);
    BU_newcomer('Three Days', 'three_days', now()->subDays(3));
    BU_newcomer('Older New', 'older_new', now()->subDay());
    BU_newcomer('Newest One', 'newest_one', now());
    $this->actingAs(buMember());

    Livewire::test(Home::class)
        ->assertSee('Newest One')
        ->assertDontSee('Older New')
        ->assertDontSee('Three Days');
});

it('leaves out blocked, muted and search-hidden members', function () {
    $viewerUser = buMember();
    $this->actingAs($viewerUser);
    $viewer = app(GetProfile::class)->forUser($viewerUser->getKey());
    $blocked = BU_newcomer('Blocked Birch', 'blocked_birch');
    $blocker = BU_newcomer('Blocking Fern', 'blocking_fern');
    $muted = BU_newcomer('Muted Moss', 'muted_moss');
    $hidden = BU_newcomer('Hidden Hazel', 'hidden_hazel');
    BU_newcomer('Visible Vale', 'visible_vale');

    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $viewer->getKey(), 'target_profile_id' => $blocked->getKey()]);
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $blocker->getKey(), 'target_profile_id' => $viewer->getKey()]);
    app(Mutes::class)->muteProfile($viewer, $muted);
    app(PrivacySettings::class)->setSearchLevel($hidden, Level::Circle);


    Livewire::test(Home::class)
        ->assertSee('Visible Vale')
        ->assertDontSee('Blocked Birch')
        ->assertDontSee('Blocking Fern')
        ->assertDontSee('Muted Moss')
        ->assertDontSee('Hidden Hazel');
});

it('marks a new member on their profile and in People, but not an established one or yourself', function () {
    BU_newcomer('Rowan Moon', 'rowan_moon');
    BU_newcomer('Old Hand', 'old_hand', now()->subDays(30));
    $this->actingAs(buMember('Robin Ash'));

    $this->get(route('bu.profile', ['handle' => 'rowan_moon']))->assertOk()->assertSee('>New</span>', false);
    $this->get(route('bu.profile', ['handle' => 'old_hand']))->assertOk()->assertDontSee('>New</span>', false);

    Livewire::test(People::class)->set('query', 'rowan')->assertSee('>New</span>', false);
    Livewire::test(People::class)->set('query', 'old hand')->assertDontSee('>New</span>', false);
    Livewire::test(People::class)->set('query', 'robin')->assertDontSee('>New</span>', false);
});

it('keeps the New chip off profiles whose details the viewer may not see', function () {
    BU_newcomer('Quiet Quill', 'quiet_quill', visibility: 'private');
    $this->actingAs(buMember());

    $this->get(route('bu.profile', ['handle' => 'quiet_quill']))->assertOk()->assertDontSee('>New</span>', false);
});

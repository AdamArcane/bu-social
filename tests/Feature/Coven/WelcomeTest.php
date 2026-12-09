<?php

use App\Models\User;
use App\Support\StarterGroupAccess;
use App\Support\StarterGroupActions;
use bu\Social\Livewire\Welcome;
use bu\Social\Onboarding\MemberOnboarding;
use bu\Social\Privacy\Level;
use bu\Social\Privacy\PrivacySettings;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(StarterGroupsSeeder::class);
});

function welcomeNewcomer(string $name = 'Wren Field'): User
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => null]);
    test()->actingAs($user);

    return $user;
}

function welcomeProfileOf(User $user): Profile
{
    return app(ProfileRepository::class)->forUser($user->getKey());
}

function welcomeMember(string $name, string $handle, array $profile = []): Profile
{
    $user = User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()]);
    $member = welcomeProfileOf($user);
    $member->update(['handle' => $handle, 'visibility' => 'public', 'lifecycle_state' => 'active', ...$profile]);

    return $member;
}

function welcomeJoin(Profile $profile, string $slug): void
{
    $group = StarterGroupAccess::groups()->where('slug', $slug)->firstOrFail();
    $previous = auth()->user();
    test()->actingAs(User::query()->findOrFail($profile->user_id));
    app(StarterGroupActions::class)->join($profile, $slug);
    test()->actingAs($previous);
    expect(Membership::query()->where('community_id', $group->getKey())->where('profile_id', $profile->getKey())->value('status'))->toBe('active');
}

it('sends a newcomer from the shell and the dashboard to the welcome flow', function () {
    welcomeNewcomer();

    $this->get(route('bu.home'))->assertRedirect(route('bu.welcome'));
    $this->get(route('dashboard'))->assertRedirect(route('bu.welcome'));
    $this->get(route('bu.welcome'))->assertOk()->assertSee('We are glad you found your way here.');
});

it('asks guests to sign in before the welcome flow', function () {
    $this->get(route('bu.welcome'))->assertRedirect(route('login'));
});

it('sends members who already finished it home', function () {
    $this->actingAs(buMember());

    Livewire::test(Welcome::class)->assertRedirect(route('bu.home'));
});

it('saves name, handle, bio and photo on the first step', function () {
    Storage::fake('public');
    $user = welcomeNewcomer();

    Livewire::test(Welcome::class)
        ->assertSet('step', 1)
        ->set('name', '  Wren Field  ')
        ->set('handle', '@Wren_Field')
        ->set('bio', 'Tea, long walks, slow mornings.')
        ->set('photo', UploadedFile::fake()->image('me.jpg', 200, 200))
        ->call('saveHello')
        ->assertHasNoErrors()
        ->assertSet('step', 2)
        ->assertSee('How this place works');

    $profile = welcomeProfileOf($user)->refresh();

    expect($user->fresh()->name)->toBe('Wren Field')
        ->and($profile->handle)->toBe('wren_field')
        ->and($profile->bio)->toBe('Tea, long walks, slow mornings.')
        ->and($profile->avatar_path)->toStartWith('avatars/')
        ->and(MemberOnboarding::query()->where('user_id', $user->id)->value('current_step'))->toBe(2);

    Storage::disk('public')->assertExists($profile->avatar_path);
});

it('explains a handle that is taken or malformed', function () {
    welcomeMember('Rowan Moon', 'rowan');
    welcomeNewcomer();

    Livewire::test(Welcome::class)
        ->set('handle', 'ROWAN')
        ->call('saveHello')
        ->assertHasErrors(['handle' => 'unique'])
        ->assertSee('Someone already has that handle.')
        ->set('handle', 'no spaces!')
        ->call('saveHello')
        ->assertHasErrors(['handle' => 'regex'])
        ->set('name', '')
        ->call('saveHello')
        ->assertHasErrors(['name' => 'required'])
        ->assertSet('step', 1);
});

it('needs agreement to the current guidelines before moving on', function () {
    $user = welcomeNewcomer();
    MemberOnboarding::for($user->id)->update(['current_step' => 2]);

    Livewire::test(Welcome::class)
        ->assertSet('step', 2)
        ->assertSee(route('bu.guidelines'), false)
        ->assertSee(route('bu.support'), false)
        ->call('acceptGuidelines')
        ->assertHasErrors(['agreed' => 'accepted'])
        ->assertSet('step', 2)
        ->set('agreed', true)
        ->call('acceptGuidelines')
        ->assertHasNoErrors()
        ->assertSet('step', 3);

    $state = MemberOnboarding::query()->where('user_id', $user->id)->sole();

    expect($state->guidelines_version)->toBe(config('bu.guidelines.version'))
        ->and($state->hasAcceptedCurrentGuidelines())->toBeTrue();

    config(['bu.guidelines.version' => '2027-01-01']);
    expect($state->fresh()->hasAcceptedCurrentGuidelines())->toBeFalse();
});

it('joins and leaves starter groups with a tap', function () {
    $user = welcomeNewcomer();
    MemberOnboarding::for($user->id)->update(['current_step' => 3]);
    $profile = welcomeProfileOf($user);

    $component = Livewire::test(Welcome::class)
        ->assertSet('step', 3)
        ->assertSee('Small Wins')
        ->assertSee('Skip for now')
        ->call('toggleGroup', 'small-wins')
        ->assertSee('1 group chosen')
        ->assertSee('Continue');

    expect(Membership::query()->where('profile_id', $profile->getKey())->where('status', 'active')->count())->toBe(1);

    $component->call('toggleGroup', 'small-wins');

    expect(Membership::query()->where('profile_id', $profile->getKey())->where('status', 'active')->count())->toBe(0);

    $component->call('toggleGroup', 'no-such-group')->assertNotFound();
});

it('suggests people who share groups first, and never blocked, private, followed or unfinished members', function () {
    $user = welcomeNewcomer();
    MemberOnboarding::for($user->id)->update(['current_step' => 3]);
    $viewer = welcomeProfileOf($user);
    welcomeJoin($viewer, 'small-wins');

    $stranger = welcomeMember('Cedar Star', 'cedar');
    $neighbour = welcomeMember('Ash Grove', 'ash');
    welcomeJoin($neighbour, 'small-wins');
    $private = welcomeMember('Quiet One', 'quiet', ['visibility' => 'followers']);
    $blocked = welcomeMember('Blocked One', 'blocked_one');
    $blocker = welcomeMember('Blocker One', 'blocker_one');
    $followed = welcomeMember('Already Followed', 'followed');
    $unfinished = User::factory()->create(['name' => 'Half Way', 'onboarding_completed_at' => null]);
    welcomeProfileOf($unfinished)->update(['handle' => 'half_way', 'visibility' => 'public']);

    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $viewer->getKey(), 'target_profile_id' => $blocked->getKey()]);
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $blocker->getKey(), 'target_profile_id' => $viewer->getKey()]);
    DB::table('social_graph_relationships')->insert([
        'id' => (string) Str::uuid(), 'source_profile_id' => $viewer->getKey(), 'target_profile_id' => $followed->getKey(),
        'relationship_type' => 'follow', 'status' => 'accepted', 'visibility' => 'followers', 'created_at' => now(), 'updated_at' => now(),
    ]);

    $component = Livewire::test(Welcome::class)->call('continueFromGroups')->assertSet('step', 4);

    expect(array_keys($component->get('suggested')))->toBe([(string) $neighbour->getKey(), (string) $stranger->getKey()]);

    $component->assertSeeInOrder(['Ash Grove', 'In one of your groups', 'Cedar Star'])
        ->assertDontSee('Quiet One')
        ->assertDontSee('Blocked One')
        ->assertDontSee('Blocker One')
        ->assertDontSee('Already Followed')
        ->assertDontSee('Half Way');
});

it('leaves out people who limited search to a circle the newcomer is outside of, and people who already asked to be friends', function () {
    $user = welcomeNewcomer();
    MemberOnboarding::for($user->id)->update(['current_step' => 3]);
    $viewer = welcomeProfileOf($user);

    $open = welcomeMember('Open Door', 'open_door');
    $hidden = welcomeMember('Hiding Hazel', 'hiding_hazel');
    $asked = welcomeMember('Asked First', 'asked_first');

    app(PrivacySettings::class)->setSearchLevel($hidden, Level::Friends);
    DB::table('social_graph_relationships')->insert([
        'id' => (string) Str::uuid(), 'source_profile_id' => $asked->getKey(), 'target_profile_id' => $viewer->getKey(),
        'relationship_type' => 'friend', 'status' => 'pending', 'visibility' => 'followers', 'created_at' => now(), 'updated_at' => now(),
    ]);

    $component = Livewire::test(Welcome::class)->call('continueFromGroups')->assertSet('step', 4);

    expect(array_keys($component->get('suggested')))->toBe([(string) $open->getKey()]);
    $component->assertDontSee('Hiding Hazel')->assertDontSee('Asked First');
});

it('follows and unfollows suggested people, and only them', function () {
    $user = welcomeNewcomer();
    MemberOnboarding::for($user->id)->update(['current_step' => 4]);
    $viewer = welcomeProfileOf($user);
    $suggested = welcomeMember('Ash Grove', 'ash');
    $other = welcomeMember('Not Suggested', 'not_suggested', ['visibility' => 'followers']);

    $component = Livewire::test(Welcome::class)
        ->assertSet('step', 4)
        ->call('toggleFollow', (string) $suggested->getKey())
        ->assertSee('Following');

    $follows = fn () => Relationship::query()->where('source_profile_id', $viewer->getKey())->where('relationship_type', 'follow')->count();
    expect($follows())->toBe(1);

    $component->call('toggleFollow', (string) $suggested->getKey());
    expect($follows())->toBe(0);

    $component->call('toggleFollow', (string) $other->getKey())->assertNotFound();
});

it('says so kindly when there is nobody to suggest yet', function () {
    $user = welcomeNewcomer();
    MemberOnboarding::for($user->id)->update(['current_step' => 4]);

    Livewire::test(Welcome::class)->assertSee('You are one of the first here');
});

it('resumes where the member left off and can step back', function () {
    $user = welcomeNewcomer();
    MemberOnboarding::for($user->id)->update(['current_step' => 3]);

    Livewire::test(Welcome::class)
        ->assertSet('step', 3)
        ->call('back')
        ->assertSet('step', 2)
        ->call('back')
        ->assertSet('step', 1)
        ->call('back')
        ->assertSet('step', 1);

    expect(MemberOnboarding::query()->where('user_id', $user->id)->value('current_step'))->toBe(3);
});

it('finishes on Home, keeping the browser timezone only when none is set', function () {
    $user = welcomeNewcomer();
    MemberOnboarding::for($user->id)->update(['current_step' => 4]);

    Livewire::test(Welcome::class)
        ->set('timezone', 'Not/AZone')
        ->call('finish')
        ->assertRedirect(route('bu.home'));

    expect($user->fresh()->onboarding_completed_at)->not->toBeNull()
        ->and($user->fresh()->timezone)->toBeNull();

    $next = welcomeNewcomer('Fern Hill');
    MemberOnboarding::for($next->id)->update(['current_step' => 4]);

    Livewire::test(Welcome::class)->set('timezone', 'America/Chicago')->call('finish');
    expect($next->fresh()->timezone)->toBe('America/Chicago');

    $set = welcomeNewcomer('Moss Bank');
    $set->forceFill(['timezone' => 'Europe/London'])->save();
    MemberOnboarding::for($set->id)->update(['current_step' => 4]);

    Livewire::test(Welcome::class)->set('timezone', 'America/Chicago')->call('finish');
    expect($set->fresh()->timezone)->toBe('Europe/London');

    $this->get(route('bu.home'))->assertOk();
});

it('asks the page to return to the top whenever the step changes', function () {
    $user = welcomeNewcomer();
    MemberOnboarding::for($user->id)->update(['current_step' => 3]);

    Livewire::test(Welcome::class)
        ->call('continueFromGroups')
        ->assertDispatched('welcome-step')
        ->call('back')
        ->assertDispatched('welcome-step');
});

<?php

use App\Models\User;
use App\Support\StarterGroupAccess;
use App\Support\StarterGroupActions;
use Coven\Social\Encouragement\GentleNotifications;
use Coven\Social\Invites\Invite;
use Coven\Social\Invites\InviteJoin;
use Coven\Social\Invites\InviteRefused;
use Coven\Social\Invites\Invites;
use Coven\Social\Livewire\InviteFriends;
use Coven\Social\Livewire\Notifications;
use Coven\Social\Livewire\Welcome;
use Coven\Social\Onboarding\MemberOnboarding;
use Coven\Social\Privacy\Circle;
use Coven\Social\Privacy\Friendships;
use Coven\Social\Support\Navigation;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(StarterGroupsSeeder::class);

    $this->ana = app(ProfileRepository::class)->forUser(covenMember('Ana Reyes')->getKey());
    $this->ana->update(['handle' => 'ana_reyes']);
    $this->ana = $this->ana->refresh()->load('user');
});

function inviteGroup(string $slug = 'small-wins'): Community
{
    return StarterGroupAccess::groups()->where('slug', $slug)->firstOrFail();
}

function inviteJoinGroup(Profile $profile, string $slug = 'small-wins'): void
{
    $previous = auth()->user();
    test()->actingAs(User::query()->findOrFail($profile->user_id));
    app(StarterGroupActions::class)->join($profile, $slug);

    if ($previous !== null) {
        test()->actingAs($previous);
    } else {
        auth()->logout();
    }
}

/** A brand-new account, signed in, holding the invite link it opened a moment ago. */
function inviteNewcomer(Invite $invite, string $name = 'Wren Field', ?callable $user = null): User
{
    session()->put(Invites::SESSION, ['code' => $invite->code, 'opened_at' => now()->getTimestamp()]);
    $newcomer = User::factory()->create(['name' => $name, 'onboarding_completed_at' => null, ...($user ? $user() : [])]);
    test()->actingAs($newcomer);

    return $newcomer;
}

function inviteProfileOf(User $user): Profile
{
    return app(ProfileRepository::class)->forUser($user->getKey());
}

it('gives each member one personal link, the same until they replace it', function () {
    $invites = app(Invites::class);
    $first = $invites->link($this->ana);

    expect($invites->link($this->ana)->is($first))->toBeTrue()
        ->and($first->code)->toMatch('/^[a-z2-9]{10}$/')
        ->and($invites->url($first))->toBe(route('coven.invite.show', ['code' => $first->code]));
});

it('shows the invite page with the link, a share button and the note a friend will see', function () {
    $this->actingAs($this->ana->user);
    $code = app(Invites::class)->link($this->ana)->code;

    $this->get(route('coven.invite'))
        ->assertOk()
        ->assertSee(route('coven.invite.show', ['code' => $code]), false)
        ->assertSee('Share your link')
        ->assertSee('Ana Reyes invited you to BU Social, a place to be you.')
        ->assertSee('Join a group and you can invite people straight into it.')
        ->assertSee('When someone joins through one of your links, they will show up here.')
        ->assertDontSee('invites sent');
});

it('lists Invite friends in the More menu', function () {
    $this->actingAs($this->ana->user);

    $urls = collect(Navigation::directory())->flatMap(fn (array $group) => array_column($group['items'], 'url'))->all();

    expect($urls)->toContain(route('coven.invite'));
});

it('welcomes a visitor with who invited them and remembers the link for signing up', function () {
    $invite = app(Invites::class)->link($this->ana);

    $this->get(route('coven.invite.show', ['code' => $invite->code]))
        ->assertOk()
        ->assertSee('Ana Reyes invited you to BU Social, a place to be you.')
        ->assertSee('Create your account')
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertSee('<meta property="og:title" content="Ana Reyes invited you · BU Social">', false)
        ->assertSessionHas(Invites::SESSION.'.code', $invite->code);

    $this->get(route('register'))->assertOk()->assertSee('Ana Reyes invited you. Welcome.');
});

it('says kindly that a replaced or unknown link no longer works, and still offers a way in', function () {
    $invite = app(Invites::class)->link($this->ana);
    app(Invites::class)->renew($this->ana);

    foreach ([$invite->code, 'nope', 'abcdefghjk'] as $code) {
        $this->get(route('coven.invite.show', ['code' => $code]))
            ->assertNotFound()
            ->assertSee('has been retired.')
            ->assertSee('Create your account')
            ->assertSessionMissing(Invites::SESSION);
    }
});

it('retires the links of someone who has been suspended', function () {
    $invite = app(Invites::class)->link($this->ana);
    $this->ana->update(['lifecycle_state' => 'suspended']);

    $this->get(route('coven.invite.show', ['code' => $invite->code]))->assertStatus(404);
});

it('sends a member who is already signed in to the person or group instead', function () {
    $invites = app(Invites::class);
    inviteJoinGroup($this->ana);
    $personal = $invites->link($this->ana);
    $group = $invites->link($this->ana, inviteGroup());

    $this->actingAs(covenMember('Bo Lind'));

    $this->get(route('coven.invite.show', ['code' => $personal->code]))->assertRedirect(route('coven.profile', ['handle' => 'ana_reyes']));
    $this->get(route('coven.invite.show', ['code' => $group->code]))->assertRedirect(route('coven.groups.show', ['group' => 'small-wins']));
    $this->get(route('coven.invite.show', ['code' => 'abcdefghjk']))->assertRedirect(route('coven.home'));
    expect(session()->has(Invites::SESSION))->toBeFalse();
});

it('records a newcomer who came through a link and tells the inviter once, quietly', function () {
    $invite = app(Invites::class)->link($this->ana);
    $wren = inviteNewcomer($invite);

    Livewire::test(Welcome::class)->assertSee('Ana invited you. Welcome to BU Social.');
    Livewire::test(Welcome::class);

    $join = InviteJoin::query()->sole();
    $notifications = SocialNotification::query()->where('profile_id', $this->ana->getKey())->get();

    expect($join->user_id)->toBe($wren->getKey())
        ->and($join->inviter_profile_id)->toBe((string) $this->ana->getKey())
        ->and($notifications)->toHaveCount(1)
        ->and($notifications->first()->kind)->toBe(GentleNotifications::INVITE_JOINED)
        ->and(session()->has(Invites::SESSION))->toBeFalse()
        // Never connected on their behalf.
        ->and(Relationship::query()->count())->toBe(0)
        ->and(app(Circle::class)->count(inviteProfileOf($wren)))->toBe(0);
});

it('gathers a day of joins into one notification with names, not a count', function () {
    $invite = app(Invites::class)->link($this->ana);

    foreach (['Wren Field', 'Kit Moss'] as $name) {
        inviteNewcomer($invite, $name);
        Livewire::test(Welcome::class);
    }

    expect(SocialNotification::query()->where('profile_id', $this->ana->getKey())->count())->toBe(1);

    $this->actingAs($this->ana->user);
    Livewire::test(Notifications::class)
        ->assertSee('Wren Field and Kit Moss joined through your invite.')
        ->assertSee('Say hello whenever it feels right.');

    $this->get(route('coven.invite'))->assertOk()->assertSee('Wren Field')->assertSee('Kit Moss');
});

it('claims nothing for an account that existed before the link was opened', function () {
    $invite = app(Invites::class)->link($this->ana);
    inviteNewcomer($invite, 'Old Hand', fn () => ['created_at' => now()->subDay()]);

    Livewire::test(Welcome::class)->assertDontSee('invited you');

    expect(InviteJoin::query()->count())->toBe(0)
        ->and(SocialNotification::query()->count())->toBe(0);
});

it('offers the newcomer a friend request or a Circle place, and does neither until they tap', function () {
    $invite = app(Invites::class)->link($this->ana);
    $wren = inviteNewcomer($invite);
    inviteOnboarding()->update(['current_step' => 4]);

    $welcome = Livewire::test(Welcome::class)
        ->assertSee('Want to stay close to Ana?')
        ->assertSee('Add Ana as a friend')
        ->assertSee('Add to my Circle');

    expect(Relationship::query()->count())->toBe(0);

    $welcome->call('befriendInviter')->assertSee('Friend request sent');
    expect(app(Friendships::class)->status(inviteProfileOf($wren), $this->ana))->toBe(Friendships::REQUESTED);

    $welcome->call('toggleInviterCircle')->assertSee('In your Circle');
    expect(app(Circle::class)->includes(inviteProfileOf($wren), $this->ana))->toBeTrue();

    $welcome->call('toggleInviterCircle')->assertSee('Add to my Circle');
    expect(app(Circle::class)->includes(inviteProfileOf($wren), $this->ana))->toBeFalse();
});

it('does not suggest the inviter twice on the people step', function () {
    $invite = app(Invites::class)->link($this->ana);
    inviteJoinGroup($this->ana);
    inviteNewcomer($invite);
    inviteOnboarding()->update(['current_step' => 4]);

    $welcome = Livewire::test(Welcome::class);

    expect($welcome->viewData('people')->pluck('id')->all())->not->toContain((string) $this->ana->getKey());
});

it('shows the newcomer a refusal from the privacy rules rather than failing', function () {
    $invite = app(Invites::class)->link($this->ana);
    $wren = inviteNewcomer($invite);
    inviteOnboarding()->update(['current_step' => 4]);
    $welcome = Livewire::test(Welcome::class);

    config(['coven.privacy.circle_limit' => 1]);
    app(Circle::class)->add(inviteProfileOf($wren), app(ProfileRepository::class)->forUser(covenMember('Kit Moss')->getKey()));

    $welcome->call('toggleInviterCircle')->assertHasErrors('inviter');

    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->ana->getKey(), 'target_profile_id' => inviteProfileOf($wren)->getKey()]);
    $welcome->call('befriendInviter')->assertStatus(404);
});

it('brings someone in through a group link straight into that group, and lands them there', function () {
    inviteJoinGroup($this->ana);
    $invite = app(Invites::class)->link($this->ana, inviteGroup());

    $this->get(route('coven.invite.show', ['code' => $invite->code]))
        ->assertOk()
        ->assertSee('Ana Reyes invited you to join them in Small Wins on BU Social, a place to be you.')
        ->assertSee('You’ll join this group');

    $wren = inviteNewcomer($invite);
    inviteOnboarding()->update(['current_step' => 3]);

    $welcome = Livewire::test(Welcome::class)->assertSee('Ana invited you');

    expect(Membership::query()->where('community_id', inviteGroup()->getKey())->where('profile_id', inviteProfileOf($wren)->getKey())->value('status'))->toBe('active')
        ->and($welcome->viewData('groups')->first()['slug'])->toBe('small-wins');

    $welcome->call('finish')->assertRedirect(route('coven.groups.show', ['group' => 'small-wins']));
});

it('lets only active members invite to a group, and retires the link when they leave', function () {
    $invites = app(Invites::class);

    expect(fn () => $invites->link($this->ana, inviteGroup()))->toThrow(InviteRefused::class);

    inviteJoinGroup($this->ana);
    $invite = $invites->link($this->ana, inviteGroup());
    expect($invites->find($invite->code))->not->toBeNull();

    $this->actingAs($this->ana->user);
    app(StarterGroupActions::class)->leave($this->ana, 'small-wins');

    expect($invites->find($invite->code))->toBeNull();
});

it('lists a link for each of the member’s groups on the invite page', function () {
    inviteJoinGroup($this->ana);
    $this->actingAs($this->ana->user);

    $page = Livewire::test(InviteFriends::class)->assertSee('Small Wins')->assertSee('id="group-small-wins"', false);
    $code = Invite::query()->whereNotNull('community_id')->sole()->code;

    $page->assertSee(route('coven.invite.show', ['code' => $code]), false);
    $this->get(route('coven.groups.show', ['group' => 'small-wins']))->assertSee(route('coven.invite').'#group-small-wins', false);
});

it('replaces every link at once, and quietly limits how often', function () {
    inviteJoinGroup($this->ana);
    $this->actingAs($this->ana->user);
    RateLimiter::clear('coven-invite-renew:'.$this->ana->getKey());

    $invites = app(Invites::class);
    $personal = $invites->link($this->ana);
    $group = $invites->link($this->ana, inviteGroup());

    $page = Livewire::test(InviteFriends::class)->call('renew')->assertSet('renewed', true)->assertSee('Your old links no longer work');

    expect($invites->find($personal->code))->toBeNull()
        ->and($invites->find($group->code))->toBeNull()
        ->and($invites->link($this->ana)->code)->not->toBe($personal->code);

    foreach (range(1, 5) as $ignored) {
        $page->call('renew')->assertHasNoErrors();
    }

    $page->call('renew')->assertHasErrors('renew')->assertSee('Please try again a little later.');
});

it('keeps a blocked newcomer off the inviter’s list and the inviter off theirs', function () {
    $invite = app(Invites::class)->link($this->ana);
    $wren = inviteNewcomer($invite);
    Livewire::test(Welcome::class);

    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => inviteProfileOf($wren)->getKey(), 'target_profile_id' => $this->ana->getKey()]);

    expect(app(Invites::class)->joinedThrough($this->ana))->toHaveCount(0)
        ->and(app(Invites::class)->arrivalOf(inviteProfileOf($wren)))->toBeNull();

    Livewire::test(Welcome::class)->assertDontSee('invited you');
});

it('claims nothing for someone blocked by the inviter before they signed up', function () {
    $invite = app(Invites::class)->link($this->ana);
    $wren = inviteNewcomer($invite);
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->ana->getKey(), 'target_profile_id' => inviteProfileOf($wren)->getKey()]);

    Livewire::test(Welcome::class);

    expect(InviteJoin::query()->count())->toBe(0);
});

it('ignores a session that holds no usable invite', function () {
    $newcomer = User::factory()->create(['onboarding_completed_at' => null]);
    $this->actingAs($newcomer);

    session()->put(Invites::SESSION, 'garbage');
    expect(app(Invites::class)->claim($newcomer, inviteProfileOf($newcomer), session()->driver()))->toBeNull()
        ->and(app(Invites::class)->held(session()->driver()))->toBeNull();

    session()->put(Invites::SESSION, ['code' => 'abcdefghjk', 'opened_at' => now()->getTimestamp()]);
    expect(app(Invites::class)->claim($newcomer, inviteProfileOf($newcomer), session()->driver()))->toBeNull();
});

function inviteOnboarding(): MemberOnboarding
{
    return MemberOnboarding::for((int) auth()->id());
}

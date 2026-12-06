<?php

use App\Models\GroupDiscussion;
use App\Models\User;
use Coven\Social\Live\Nudge;
use Coven\Social\Live\Nudger;
use Coven\Social\Live\Preferences;
use Coven\Social\Livewire\Composer;
use Coven\Social\Livewire\Conversation;
use Coven\Social\Livewire\Home;
use Coven\Social\Messaging\Messenger;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Notifications\Actions\CreateNotification;
use Liberu\SocialNetwork\Notifications\Actions\MarkRead;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;

function liveMember(string $name): array
{
    $user = covenMember($name);
    test()->actingAs($user);

    return [$user, app(GetProfile::class)->forUser($user->getKey())];
}

/** Posts as $author, then signs back in as whoever was reading, so their open page checks as them. */
function livePost(User $author, string $body, string $audience = 'public'): void
{
    $reader = auth()->user();
    Livewire::actingAs($author)->test(Composer::class)->set('body', $body)->set('audience', $audience)->call('publish')->assertHasNoErrors();

    if ($reader !== null) {
        test()->actingAs($reader);
    }
}

function liveSocket(): void
{
    config([
        'broadcasting.connections.coven' => [
            'driver' => 'reverb',
            'key' => 'test-key',
            'secret' => 'test-secret',
            'app_id' => 'test-app',
            'options' => ['host' => '127.0.0.1', 'port' => 8080, 'scheme' => 'http', 'useTLS' => false],
            'client_options' => ['timeout' => 1, 'connect_timeout' => 1],
        ],
    ]);
}

/** @return list<string> */
function nudgedProfiles(string $type): array
{
    return Event::dispatched(Nudge::class, fn (Nudge $nudge) => $nudge->type === $type)
        ->flatMap(fn (array $call) => $call[0]->profileIds)->unique()->sort()->values()->all();
}

beforeEach(function () {
    $this->withoutDefer();
    [$this->readerUser, $this->reader] = liveMember('Reader');
    [$this->friendUser, $this->friend] = liveMember('Friend');
    $this->actingAs($this->readerUser);
    app(CreateRelationship::class)->follow($this->reader, $this->friend);
});

describe('the endpoints', function () {
    it('keeps guests out', function () {
        auth()->logout();

        $this->getJson(route('coven.live.counts'))->assertUnauthorized();
        $this->postJson(route('coven.live.preference'), ['enabled' => false])->assertUnauthorized();
    });

    it('returns the badge counts without caching', function () {
        app(CreateNotification::class)->handle((string) $this->reader->getKey(), 'engagement.like');

        $this->actingAs($this->readerUser)->getJson(route('coven.live.counts'))
            ->assertOk()->assertExactJson(['notifications' => 1, 'messages' => 0])
            ->assertHeader('Cache-Control', 'no-store, private');
    });

    it('saves the live updates switch for the member only', function () {
        $preferences = app(Preferences::class);
        expect($preferences->liveUpdates((string) $this->reader->getKey()))->toBeTrue();

        $this->actingAs($this->readerUser)->postJson(route('coven.live.preference'), ['enabled' => false])
            ->assertOk()->assertExactJson(['enabled' => false]);
        $this->postJson(route('coven.live.preference'), ['enabled' => 'sometimes'])->assertUnprocessable();

        expect($preferences->liveUpdates((string) $this->reader->getKey()))->toBeFalse()
            ->and($preferences->liveUpdates((string) $this->friend->getKey()))->toBeTrue();

        $this->postJson(route('coven.live.preference'), ['enabled' => true])->assertOk();
        expect($preferences->liveUpdates((string) $this->reader->getKey()))->toBeTrue();
    });

    it('signs a subscription to your own channel and nobody else\'s', function () {
        $this->actingAs($this->readerUser)
            ->postJson(route('coven.live.auth'), ['socket_id' => '1234.5678', 'channel_name' => 'private-coven.live.'.$this->reader->getKey()])
            ->assertNotFound();

        liveSocket();

        $this->postJson(route('coven.live.auth'), ['socket_id' => '1234.5678', 'channel_name' => 'private-coven.live.'.$this->reader->getKey()])
            ->assertOk()->assertJsonStructure(['auth']);
        $this->postJson(route('coven.live.auth'), ['socket_id' => '1234.5678', 'channel_name' => 'private-coven.live.'.$this->friend->getKey()])
            ->assertForbidden();
        $this->postJson(route('coven.live.auth'), ['socket_id' => '1234.5678', 'channel_name' => 'presence-social-conversations.'.Str::uuid()])
            ->assertForbidden();
    });
});

describe('the page', function () {
    it('tells the browser how to stay current, with polling only when no websocket is set up', function () {
        $config = fn () => json_decode(html_entity_decode(str($this->actingAs($this->readerUser)->get(route('coven.home'))->assertOk()->getContent())
            ->match('/<meta name="coven-live" content="([^"]+)"/')->toString()), true);

        expect($config())->toMatchArray([
            'enabled' => true,
            'countsUrl' => route('coven.live.counts'),
            'preferenceUrl' => route('coven.live.preference'),
            'socket' => null,
        ])->and($config()['poll'])->toMatchArray(['notifications' => 60, 'feed' => 90]);

        liveSocket();
        expect($config()['socket'])->toBe([
            'key' => 'test-key',
            'channel' => 'coven.live.'.$this->reader->getKey(),
            'authUrl' => route('coven.live.auth'),
            'path' => '/coven-live',
        ]);

        app(Preferences::class)->setLiveUpdates((string) $this->reader->getKey(), false);
        expect($config()['enabled'])->toBeFalse();
    });

    it('leaves live updates out entirely when the site turns them off', function () {
        config(['coven.live.enabled' => false]);

        $this->actingAs($this->readerUser)->get(route('coven.home'))->assertOk()
            ->assertDontSee('name="coven-live"', false);

        $this->get(route('coven.settings.profile'))->assertOk()
            ->assertDontSee('covenLiveSwitch', false);
    });

    it('renders the badge from the server, ready for the script to update', function () {
        app(CreateNotification::class)->handle((string) $this->reader->getKey(), 'engagement.like');

        $this->actingAs($this->readerUser)->get(route('coven.home'))->assertOk()
            ->assertSee('Notifications, 1 new')
            ->assertSee('$store.covenCounts?.[', false);
    });

    it('keeps the live updates switch on Edit profile, out of the account menu', function () {
        $this->actingAs($this->readerUser)->get(route('coven.home'))->assertOk()
            ->assertDontSee('covenLiveSwitch', false);

        $this->get(route('coven.settings.profile'))->assertOk()
            ->assertSee('covenLiveSwitch', false)
            ->assertSee('Live updates');
    });
});

describe('nudges', function () {
    it('sends nothing when no websocket is set up', function () {
        Event::fake([Nudge::class]);

        livePost($this->friendUser, 'A quiet evening walk');

        Event::assertNotDispatched(Nudge::class);
    });

    it('nudges followers about a new post, never the author, blocked people or a private post', function () {
        liveSocket();
        Event::fake([Nudge::class]);
        [$blockedUser, $blocked] = liveMember('Blocked');
        app(CreateRelationship::class)->follow($blocked, $this->friend);
        Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->friend->getKey(), 'target_profile_id' => $blocked->getKey()]);

        livePost($this->friendUser, 'Made soup for the neighbours');

        expect(nudgedProfiles(Nudger::FEED))->toBe([(string) $this->reader->getKey()]);
        Event::assertDispatched(Nudge::class, fn (Nudge $nudge) => $nudge->broadcastWith() === ['type' => 'feed']
            && $nudge->broadcastAs() === 'nudge'
            && $nudge->broadcastConnections() === ['coven']
            && $nudge->broadcastOn()[0]->name === 'private-coven.live.'.$this->reader->getKey());

        Event::fake([Nudge::class]);
        livePost($this->friendUser, 'Just for me', 'private');
        Event::assertNotDispatched(Nudge::class);
    });

    it('nudges the rest of a group about a new discussion', function () {
        liveSocket();
        $this->seed(StarterGroupsSeeder::class);
        $group = Community::query()->where('slug', 'small-wins')->firstOrFail();
        [, $outsider] = liveMember('Outsider');
        [, $left] = liveMember('Left the group');
        foreach ([$this->reader, $this->friend] as $profile) {
            Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $profile->getKey(), 'status' => 'active']);
        }
        Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $left->getKey(), 'status' => 'left']);
        Event::fake([Nudge::class]);

        GroupDiscussion::query()->create(['community_id' => $group->getKey(), 'profile_id' => $this->friend->getKey(), 'title' => 'Small win', 'body' => 'I went outside today.']);

        $activeOthers = Membership::query()->where('community_id', $group->getKey())->where('status', 'active')
            ->where('profile_id', '!=', $this->friend->getKey())->pluck('profile_id')->map(fn ($id) => (string) $id)->all();

        // Everyone active in the group (the seeded host included), never the author, an outsider or someone who left.
        expect(nudgedProfiles(Nudger::FEED))->toContain((string) $this->reader->getKey())
            ->not->toContain((string) $this->friend->getKey())
            ->not->toContain((string) $outsider->getKey())
            ->not->toContain((string) $left->getKey())
            ->and(nudgedProfiles(Nudger::FEED))->toEqualCanonicalizing($activeOthers);
    });

    it('nudges the owner when a notification arrives or is read', function () {
        liveSocket();
        Event::fake([Nudge::class]);

        $notification = app(CreateNotification::class)->handle((string) $this->reader->getKey(), 'engagement.like');
        expect(nudgedProfiles(Nudger::NOTIFICATIONS))->toBe([(string) $this->reader->getKey()]);

        Event::fake([Nudge::class]);
        $this->actingAs($this->readerUser);
        app(MarkRead::class)->handle($this->reader, (string) $notification->getKey());
        expect(nudgedProfiles(Nudger::NOTIFICATIONS))->toBe([(string) $this->reader->getKey()]);
    });

    it('carries ids only and splits large audiences', function () {
        liveSocket();
        Event::fake([Nudge::class]);

        app(Nudger::class)->send(collect(range(1, 250))->map(fn (int $i) => "profile-{$i}")->push('profile-1', ''), Nudger::CONVERSATION, 'conversation-7');

        Event::assertDispatchedTimes(Nudge::class, 3);
        Event::assertDispatched(Nudge::class, fn (Nudge $nudge) => $nudge->broadcastWith() === ['type' => 'conversation', 'id' => 'conversation-7']);
        expect(nudgedProfiles(Nudger::CONVERSATION))->toHaveCount(250);
    });

    it('never lets an unreachable websocket server stop someone posting', function () {
        liveSocket();
        config(['broadcasting.connections.coven.options.port' => 1]);
        Log::spy();

        livePost($this->friendUser, 'Still posted');

        $this->assertDatabaseHas('social_publications', ['body' => 'Still posted']);
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'Live update not sent'));
    });
});

describe('the feed pill', function () {
    it('holds new posts behind a pill until the member asks for them', function () {
        $this->travelTo(now()->subMinutes(5));
        livePost($this->friendUser, 'Earlier today');
        $this->travelBack();

        $home = Livewire::actingAs($this->readerUser)->test(Home::class)
            ->assertSee('Earlier today')->assertSet('newCount', 0)
            ->assertSee("covenLive(['feed'], 90, 'checkForNew')", false);

        $this->travel(5)->seconds();
        livePost($this->friendUser, 'Something just happened');
        $this->travel(1)->seconds();
        livePost($this->friendUser, 'And one more thing');

        // Any other update leaves the reader's place alone.
        $home->call('loadMore')->assertDontSee('Something just happened')
            ->call('checkForNew')->assertSet('newCount', 2)->assertSee('2 new posts')
            ->call('showNew')->assertSet('newCount', 0)->assertDispatched('coven-feed-top')
            ->assertSeeInOrder(['And one more thing', 'Something just happened', 'Earlier today'])
            ->assertDontSee('2 new posts');
    });

    it('does not count your own posts, people you blocked, or the other tab', function () {
        $home = Livewire::actingAs($this->readerUser)->test(Home::class);
        $this->travel(5)->seconds();

        livePost($this->readerUser, 'My own thought');
        Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->reader->getKey(), 'target_profile_id' => $this->friend->getKey()]);
        livePost($this->friendUser, 'From someone I blocked');

        $home->call('checkForNew')->assertSet('newCount', 0)->assertDontSee('new post');

        $this->seed(StarterGroupsSeeder::class);
        $group = Community::query()->where('slug', 'small-wins')->firstOrFail();
        Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $this->reader->getKey(), 'status' => 'active']);
        [, $stranger] = liveMember('Group friend');
        Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $stranger->getKey(), 'status' => 'active']);
        GroupDiscussion::query()->create(['community_id' => $group->getKey(), 'profile_id' => $stranger->getKey(), 'title' => 'New here', 'body' => 'Hello all']);
        $this->actingAs($this->readerUser);

        $home->call('checkForNew')->assertSet('newCount', 1)->assertSee('1 new post')
            ->set('show', 'people')->assertSet('newCount', 0)
            ->call('checkForNew')->assertSet('newCount', 0);
    });

    it('stops counting at the cap', function () {
        config(['coven.live.feed_cap' => 3]);
        $home = Livewire::actingAs($this->readerUser)->test(Home::class);
        $this->travel(5)->seconds();

        foreach (range(1, 4) as $i) {
            livePost($this->friendUser, "Post {$i}");
        }

        $home->call('checkForNew')->assertSet('newCount', 3)->assertSee('3+ new posts');
    });

    it('shows your own post at once', function () {
        $home = Livewire::actingAs($this->readerUser)->test(Home::class);
        $this->travel(5)->seconds();

        livePost($this->readerUser, 'Shared just now');

        $home->dispatch('coven-post-published')->assertSee('Shared just now')->assertSet('newCount', 0);
    });
});

describe('conversations', function () {
    beforeEach(function () {
        $this->actingAs($this->friendUser);
        app(CreateRelationship::class)->follow($this->friend, $this->reader);
    });

    it('nudges the other person, never the sender, with only the conversation id', function () {
        liveSocket();
        Event::fake([Nudge::class]);

        $message = app(Messenger::class)->startWith($this->friend, $this->reader, 'Thinking of you today');

        expect(nudgedProfiles(Nudger::CONVERSATION))->toBe([(string) $this->reader->getKey()]);
        Event::assertDispatched(Nudge::class, fn (Nudge $nudge) => $nudge->broadcastWith() === ['type' => 'conversation', 'id' => (string) $message->conversation_id]);
    });

    it('tells an open conversation when the other person replies, not when you write', function () {
        $message = app(Messenger::class)->startWith($this->friend, $this->reader, 'Thinking of you today');
        $this->actingAs($this->readerUser);

        $conversation = Livewire::test(Conversation::class, ['conversation' => (string) $message->conversation_id])
            ->assertSee("covenLive(['conversation'], 20, 'poll'", false)
            ->call('poll')->assertNotDispatched('coven-conversation-new');

        $this->travel(1)->seconds();
        $this->actingAs($this->friendUser);
        app(Messenger::class)->send($this->friend, (string) $message->conversation_id, 'Are you around later?');
        $this->actingAs($this->readerUser);

        $conversation->call('poll')->assertDispatched('coven-conversation-new')->assertSee('Are you around later?');

        $this->travel(1)->seconds();
        $conversation->set('body', 'Yes, after dinner')->call('send')->assertDispatched('coven-message-sent')
            ->call('poll')->assertNotDispatched('coven-conversation-new');
    });

    it('counts unread messages for the badge', function () {
        // Friends reach each other's inbox directly; anyone else lands in Requests, which is not counted.
        Relationship::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->reader->getKey(), 'target_profile_id' => $this->friend->getKey(), 'relationship_type' => 'friend', 'status' => 'accepted']);
        app(Messenger::class)->startWith($this->friend, $this->reader, 'Thinking of you today');

        $this->actingAs($this->readerUser)->getJson(route('coven.live.counts'))
            ->assertOk()->assertJson(['messages' => 1]);
    });
});

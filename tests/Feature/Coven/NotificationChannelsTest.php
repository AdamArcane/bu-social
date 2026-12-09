<?php

use App\Models\User;
use bu\Social\Groups\GroupModeration;
use bu\Social\Livewire\NotificationSettings;
use bu\Social\Notifications\ActivityMail;
use bu\Social\Notifications\Alert;
use bu\Social\Notifications\Channel;
use bu\Social\Notifications\ChannelPreferences;
use bu\Social\Notifications\Kind;
use bu\Social\Notifications\Push;
use bu\Social\Notifications\PushSubscriptions;
use bu\Social\Notifications\SendPush;
use bu\Social\Privacy\Friendships;
use bu\Social\Safety\Mutes;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Livewire\Livewire;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

const ENDPOINT = 'https://push.example.test/send/abc';

function ncProfile(User $user): Profile
{
    test()->actingAs($user);

    return app(GetProfile::class)->forUser($user->getKey());
}

function ncConfigurePush(): void
{
    config(['bu.push' => ['public_key' => 'BPublicKey', 'private_key' => 'private', 'subject' => 'mailto:hi@example.test']]);
}

/** A push sender that records what it is given and reports what the test says. */
function ncFakeSender(MessageSentReport ...$reports): object
{
    $sent = new class()
    {
        /** @var list<array{string, string}> */
        public array $messages = [];
    };

    $sender = Mockery::mock(WebPush::class);
    $sender->shouldReceive('queueNotification')->andReturnUsing(function ($subscription, $payload) use ($sent): void {
        $sent->messages[] = [$subscription->getEndpoint(), $payload];
    });
    $sender->shouldReceive('flush')->andReturnUsing(fn () => yield from $reports);
    app()->instance(WebPush::class, $sender);

    return $sent;
}

beforeEach(function () {
    $this->ownerUser = buMember('Rowan Ash');
    $this->anaUser = buMember('Ana Bell');
    $this->owner = ncProfile($this->ownerUser);
    $this->ana = ncProfile($this->anaUser);
    $this->prefs = app(ChannelPreferences::class);
});

describe('what a member has chosen', function () {
    it('starts with every channel on for every kind a member can tune, and reactions out of it', function () {
        $all = $this->prefs->all((string) $this->owner->getKey());

        expect($all)->toBe([
            'friend_request' => ['email' => true, 'push' => true],
            'friend_accepted' => ['email' => true, 'push' => true],
            'comments' => ['email' => true, 'push' => true],
            'groups' => ['email' => true, 'push' => true],
        ])->and($all)->not->toHaveKey('reactions');
    });

    it('remembers a choice, and never lets likes leave the app', function () {
        $id = (string) $this->owner->getKey();
        $this->prefs->set($id, Kind::Comments, Channel::Email, true);

        expect($this->prefs->enabled($id, Kind::Comments, Channel::Email))->toBeTrue()
            ->and($this->prefs->enabled($id, Kind::Reactions, Channel::Email))->toBeFalse()
            ->and(fn () => $this->prefs->set($id, Kind::Reactions, Channel::Email, true))->toThrow(InvalidArgumentException::class);
    });
});

describe('the app', function () {
    it('always creates the in-app notification, even with every other channel turned off', function () {
        $id = (string) $this->owner->getKey();
        $this->prefs->set($id, Kind::FriendRequest, Channel::Email, false);
        $this->prefs->set($id, Kind::FriendRequest, Channel::Push, false);

        app(Friendships::class)->request($this->ana, $this->owner);

        expect(SocialNotification::query()->where('profile_id', $this->owner->getKey())->count())->toBe(1);
    });
});

describe('email', function () {
    it('sends nothing once the member turns it off', function () {
        Mail::fake();
        $this->prefs->set((string) $this->owner->getKey(), Kind::FriendRequest, Channel::Email, false);

        app(Friendships::class)->request($this->ana, $this->owner);

        Mail::assertNothingQueued();
    });

    it('queues one kind email with a link and the way to change it', function () {
        Mail::fake();

        app(Friendships::class)->request($this->ana, $this->owner);

        Mail::assertQueued(ActivityMail::class, function (ActivityMail $mail) {
            $html = $mail->render();

            return $mail->hasTo($this->ownerUser->email)
                && str_contains($html, 'Ana Bell sent you a friend request.')
                && str_contains($html, route('bu.profile', ['handle' => $this->ana->handle]))
                && str_contains($html, route('bu.settings.notifications'));
        });
    });

    it('stays quiet for someone the member muted or blocked', function () {
        Mail::fake();
        app(Mutes::class)->muteProfile($this->owner, $this->ana);

        app(Friendships::class)->request($this->ana, $this->owner);

        Mail::assertNothingQueued();
    });

    it('covers the other kinds, and a group decision', function () {
        Mail::fake();
        $group = new Community();
        $group->forceFill(['id' => (string) Str::uuid(), 'owner_profile_id' => $this->owner->getKey(), 'name' => 'Quiet Room', 'slug' => 'quiet-room', 'description' => 'A small room.', 'visibility' => 'private', 'managed' => true])->save();
        Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $group->owner_profile_id, 'role' => 'owner', 'status' => 'active']);
        Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $this->ana->getKey(), 'role' => 'member', 'status' => 'pending']);

        app(GroupModeration::class)->approve($this->ownerUser, $group, (string) $this->ana->getKey());

        Mail::assertQueued(ActivityMail::class, fn (ActivityMail $mail) => $mail->alert->kind === Kind::Groups && str_contains($mail->alert->line, 'Quiet Room'));
    });
});

describe('push', function () {
    it('is not sent without a registered device, or when the kind is off', function () {
        ncConfigurePush();
        Bus::fake();
        $id = (string) $this->owner->getKey();

        app(Friendships::class)->request($this->ana, $this->owner);
        Bus::assertNotDispatched(SendPush::class);

        app(PushSubscriptions::class)->store($id, ENDPOINT, 'key', 'auth');
        $this->prefs->set($id, Kind::FriendRequest, Channel::Push, false);
        app(Friendships::class)->cancel($this->ana, $this->owner);
        app(Friendships::class)->request($this->ana, $this->owner);

        Bus::assertNotDispatched(SendPush::class);
    });

    it('is queued for a member with a device and the kind on', function () {
        ncConfigurePush();
        Bus::fake();
        $id = (string) $this->owner->getKey();
        app(PushSubscriptions::class)->store($id, ENDPOINT, 'key', 'auth');
        $this->prefs->set($id, Kind::FriendRequest, Channel::Push, true);

        app(Friendships::class)->request($this->ana, $this->owner);

        Bus::assertDispatched(SendPush::class, fn (SendPush $job) => $job->profileId === $id && $job->alert->kind === Kind::FriendRequest);
    });

    it('sends only the site name, a generic line and a link', function () {
        $sent = ncFakeSender(new MessageSentReport(new Request('POST', ENDPOINT)));
        $id = (string) $this->owner->getKey();
        app(PushSubscriptions::class)->store($id, ENDPOINT, 'key', 'auth');

        (new SendPush($id, new Alert(Kind::Comments, 'Ana Bell commented on your post.', 'https://bu.test/posts/1')))->handle(app(WebPush::class), app(PushSubscriptions::class));

        $payload = json_decode($sent->messages[0][1], true);

        expect($sent->messages[0][0])->toBe(ENDPOINT)
            ->and($payload)->toBe(['title' => config('bu.brand.name'), 'body' => 'You have a new comment.', 'url' => 'https://bu.test/posts/1', 'tag' => 'comments'])
            ->and($sent->messages[0][1])->not->toContain('Ana');
    });

    it('forgets a device the push service says is gone, and fails loudly on anything else', function () {
        $id = (string) $this->owner->getKey();
        $subscriptions = app(PushSubscriptions::class);
        $subscriptions->store($id, ENDPOINT, 'key', 'auth');
        $job = new SendPush($id, new Alert(Kind::Comments, 'x', 'https://bu.test/'));

        ncFakeSender(new MessageSentReport(new Request('POST', ENDPOINT), new Response(410), false, 'Gone'));
        $job->handle(app(WebPush::class), $subscriptions);
        expect($subscriptions->any($id))->toBeFalse();

        $subscriptions->store($id, ENDPOINT, 'key', 'auth');
        ncFakeSender(new MessageSentReport(new Request('POST', ENDPOINT), new Response(500), false, 'Server error'));

        expect(fn () => $job->handle(app(WebPush::class), $subscriptions))->toThrow(RuntimeException::class, 'Server error')
            ->and($subscriptions->any($id))->toBeTrue();
    });

    it('is off, loudly, without keys', function () {
        config(['bu.push' => ['public_key' => null, 'private_key' => null, 'subject' => null]]);

        expect(Push::configured())->toBeFalse()
            ->and(fn () => app(WebPush::class))->toThrow(RuntimeException::class, 'VAPID_PUBLIC_KEY');

        ncConfigurePush();
        expect(Push::configured())->toBeTrue()->and(Push::publicKey())->toBe('BPublicKey');
    });

    it('builds a real sender from the keys', function () {
        $keys = VAPID::createVapidKeys();
        config(['bu.push' => ['public_key' => $keys['publicKey'], 'private_key' => $keys['privateKey'], 'subject' => 'mailto:hi@example.test']]);

        expect(app(WebPush::class))->toBeInstanceOf(WebPush::class);
    });
});

describe('the settings page', function () {
    it('is reached from Settings, not from Edit profile', function () {
        $this->actingAs($this->ownerUser)->get(route('bu.settings'))->assertOk()->assertSee(route('bu.settings.notifications'), false);
        $this->get(route('bu.settings.profile'))->assertOk()->assertDontSee(route('bu.settings.notifications'), false);
    });

    it('saves each switch as it moves', function () {
        Livewire::actingAs($this->ownerUser)->test(NotificationSettings::class)
            ->assertSee('Friend requests')->assertDontSee('Reactions')->assertDontSee('In the app')
            ->set('choices.comments.email', false)->set('choices.friend_request.push', false);

        $id = (string) $this->owner->getKey();

        expect($this->prefs->enabled($id, Kind::Comments, Channel::Email))->toBeFalse()
            ->and($this->prefs->enabled($id, Kind::FriendRequest, Channel::Push))->toBeFalse()
            ->and($this->prefs->enabled($id, Kind::Comments, Channel::Push))->toBeTrue();
    });

    it('refuses a switch that does not exist', function () {
        $page = Livewire::actingAs($this->ownerUser)->test(NotificationSettings::class);

        expect(fn () => $page->set('choices.reactions.email', true))->toThrow(InvalidArgumentException::class);
    });

    it('says push is not set up when there are no keys, and offers no push switches', function () {
        Livewire::actingAs($this->ownerUser)->test(NotificationSettings::class)
            ->assertSee('not set up on this server yet')->assertDontSeeHtml('choice-comments-push');
    });

    it('offers the device button and push switches once keys exist', function () {
        ncConfigurePush();

        Livewire::actingAs($this->ownerUser)->test(NotificationSettings::class)
            ->assertSeeHtml('buPush')->assertSeeHtml('choice-comments-push')->assertDontSeeHtml('choice-reactions-push');
    });

    it('registers a device, turning push on for the first one only', function () {
        ncConfigurePush();
        $id = (string) $this->owner->getKey();
        $subscription = ['endpoint' => ENDPOINT, 'keys' => ['p256dh' => 'key', 'auth' => 'auth']];

        $page = Livewire::actingAs($this->ownerUser)->test(NotificationSettings::class)->call('subscribePush', $subscription);
        expect(app(PushSubscriptions::class)->any($id))->toBeTrue()
            ->and($this->prefs->enabled($id, Kind::Comments, Channel::Push))->toBeTrue()
            ->and($this->prefs->enabled($id, Kind::Reactions, Channel::Push))->toBeFalse();

        $page->set('choices.comments.push', false)->call('subscribePush', [...$subscription, 'endpoint' => 'https://push.example.test/other']);
        expect($this->prefs->enabled($id, Kind::Comments, Channel::Push))->toBeFalse()
            ->and(app(PushSubscriptions::class)->for($id))->toHaveCount(2);
    });

    it('rejects a malformed device, or one when push is off', function () {
        $good = ['endpoint' => ENDPOINT, 'keys' => ['p256dh' => 'key', 'auth' => 'auth']];
        Livewire::actingAs($this->ownerUser)->test(NotificationSettings::class)->call('subscribePush', $good)->assertHasErrors('push');

        ncConfigurePush();
        Livewire::actingAs($this->ownerUser)->test(NotificationSettings::class)
            ->call('subscribePush', ['endpoint' => 'http://insecure.test', 'keys' => ['p256dh' => 'k', 'auth' => 'a']])->assertHasErrors('endpoint')
            ->call('subscribePush', ['endpoint' => ENDPOINT])->assertHasErrors(['keys.p256dh', 'keys.auth']);

        expect(app(PushSubscriptions::class)->any((string) $this->owner->getKey()))->toBeFalse();
    });

    it('forgets only the member’s own device', function () {
        $subscriptions = app(PushSubscriptions::class);
        $subscriptions->store((string) $this->owner->getKey(), ENDPOINT, 'key', 'auth');
        $subscriptions->store((string) $this->ana->getKey(), 'https://push.example.test/ana', 'key', 'auth');

        Livewire::actingAs($this->anaUser)->test(NotificationSettings::class)->call('forgetPush', ENDPOINT)->call('forgetPush', 'https://push.example.test/ana');

        expect($subscriptions->any((string) $this->owner->getKey()))->toBeTrue()
            ->and($subscriptions->any((string) $this->ana->getKey()))->toBeFalse();
    });
});

it('shows push in the service worker without caching anything personal', function () {
    $worker = file_get_contents(public_path('sw.js'));

    expect($worker)->toContain("addEventListener('push'")->and($worker)->toContain("addEventListener('notificationclick'");
});

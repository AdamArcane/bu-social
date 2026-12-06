<?php

use Coven\Social\Livewire\Conversation;
use Coven\Social\Livewire\Messages;
use Coven\Social\Livewire\MessageSettings;
use Coven\Social\Livewire\NewMessage;
use Coven\Social\Messaging\Closeness;
use Coven\Social\Messaging\ConversationRepair;
use Coven\Social\Messaging\Inbox;
use Coven\Social\Messaging\MessagePreferences;
use Coven\Social\Messaging\MessagingRefused;
use Coven\Social\Messaging\Messenger;
use Coven\Social\Messaging\Presenter;
use Coven\Social\Safety\Report;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Messaging\Actions\SendMessage;
use Liberu\SocialNetwork\Messaging\Models\Message;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function messagingMember(string $name, string $handle): Profile
{
    $profile = app(ProfileRepository::class)->forUser(covenMember($name)->getKey());
    $profile->update(['handle' => $handle]);

    return $profile->fresh(['user']);
}

function messagingFollow(Profile $source, Profile $target): void
{
    Relationship::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $source->getKey(),
        'target_profile_id' => $target->getKey(),
        'relationship_type' => 'follow',
        'status' => 'accepted',
    ]);
}

function messagingFriends(Profile $a, Profile $b): void
{
    Relationship::query()->create([
        'id' => (string) Str::uuid(),
        'source_profile_id' => $a->getKey(),
        'target_profile_id' => $b->getKey(),
        'relationship_type' => 'friend',
        'status' => 'accepted',
    ]);
}

function messagingCircle(Profile $owner, Profile $member): void
{
    DB::table('coven_circle_members')->insert([
        'owner_profile_id' => $owner->getKey(), 'member_profile_id' => $member->getKey(),
        'created_at' => now(), 'updated_at' => now(),
    ]);
}

function messagingBlock(Profile $source, Profile $target): void
{
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $source->getKey(), 'target_profile_id' => $target->getKey()]);
}

/** Send as someone, the way the pages do. */
function messagingSend(Profile $from, Profile $to, string $body): Message
{
    test()->actingAs($from->user);

    return app(Messenger::class)->startWith($from, $to, $body);
}

beforeEach(function () {
    $this->ash = messagingMember('Ash Reed', 'ash');
    $this->rowan = messagingMember('Rowan Moon', 'rowan');
    $this->wren = messagingMember('Wren Hale', 'wren');
});

it('shows a calm empty inbox', function () {
    $this->actingAs($this->ash->user)
        ->get('/messages')
        ->assertOk()
        ->assertSee('No conversations yet')
        ->assertSee('Start a conversation');
});

it('delivers a message from a friend straight to your inbox', function () {
    messagingFriends($this->rowan, $this->ash);

    messagingSend($this->ash, $this->rowan, 'Thinking of you today.');

    $this->actingAs($this->rowan->user);
    $inbox = app(Inbox::class)->for($this->rowan);

    expect($inbox)->toHaveCount(1)
        ->and($inbox->first()->isRequest)->toBeFalse()
        ->and($inbox->first()->unread)->toBe(1)
        ->and(app(Inbox::class)->unreadCount($this->rowan))->toBe(1);

    Livewire::test(Messages::class)
        ->assertSee('Ash Reed')
        ->assertSee('Thinking of you today.')
        ->assertDontSee('Requests');
});

it('delivers a message from someone in your Circle straight to your inbox', function () {
    messagingCircle($this->rowan, $this->ash);

    messagingSend($this->ash, $this->rowan, 'Thinking of you.');

    expect(app(Inbox::class)->for($this->rowan)->first()->isRequest)->toBeFalse();
});

it('holds a message from someone who only shares a group as a request', function () {
    $this->seed(StarterGroupsSeeder::class);
    $group = Community::query()->firstOrFail();
    foreach ([$this->ash, $this->rowan] as $profile) {
        Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $profile->getKey(), 'status' => 'active']);
    }

    messagingSend($this->ash, $this->rowan, 'Saw your post in the group.');

    expect(app(Inbox::class)->for($this->rowan)->first()->isRequest)->toBeTrue();
});

it('holds a message from outside your circle as a request', function () {
    messagingSend($this->ash, $this->rowan, 'Hi, we have not met.');

    $this->actingAs($this->rowan->user);

    expect(app(Inbox::class)->for($this->rowan)->first()->isRequest)->toBeTrue()
        ->and(app(Inbox::class)->unreadCount($this->rowan))->toBe(0);

    Livewire::test(Messages::class)
        ->assertSee('Requests')
        ->assertDontSee('Hi, we have not met.')
        ->call('show', 'requests')
        ->assertSee('Hi, we have not met.')
        ->assertSee('Your settings send these here first.');

    // The sender's own side is an ordinary conversation.
    expect(app(Inbox::class)->for($this->ash)->first()->isRequest)->toBeFalse();
});

it('moves a request into conversations when accepted', function () {
    $conversation = messagingSend($this->ash, $this->rowan, 'Hello there.')->conversation_id;

    $this->actingAs($this->rowan->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->assertSee('A message request')
        ->call('accept')
        ->assertDontSee('A message request');

    expect(app(Inbox::class)->for($this->rowan)->first()->isRequest)->toBeFalse();
});

it('offers a private repair prompt that either participant can put aside', function () {
    messagingFriends($this->ash, $this->rowan);
    $conversation = messagingSend($this->ash, $this->rowan, 'That came out wrong.')->conversation_id;

    $this->actingAs($this->ash->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->assertSee('Clear up a misunderstanding')
        ->call('startRepair')
        ->assertSee('A chance to try again')
        ->assertSee('You invited a fresh conversation.')
        ->assertDontSee('Clear up a misunderstanding');

    expect(Message::query()->count())->toBe(2)
        ->and(Message::query()->get()->map->displayBody()->contains(fn (string $body): bool => str_contains($body, 'Would you be open to trying again?')))->toBeTrue()
        ->and(DB::table('social_messages')->whereNotNull('body')->count())->toBe(0);

    Livewire::test(Conversation::class, ['conversation' => $conversation])->call('startRepair');
    expect(Message::query()->count())->toBe(2);

    $this->actingAs($this->rowan->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->assertSee('Ash Reed invited a fresh conversation.')
        ->call('closeRepair')
        ->assertDontSee('A chance to try again');

    expect(app(ConversationRepair::class)->active($conversation))->toBeNull();

    $this->actingAs($this->ash->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])->assertSee('Clear up a misunderstanding');
});

it('only lets accepted conversation participants start a repair', function () {
    $conversation = messagingSend($this->ash, $this->rowan, 'Hello there.')->conversation_id;

    $this->actingAs($this->rowan->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->assertDontSee('Clear up a misunderstanding');
    expect(fn () => app(ConversationRepair::class)->start($this->rowan, $conversation))
        ->toThrow(HttpException::class);

    $this->actingAs($this->wren->user);
    expect(fn () => app(ConversationRepair::class)->start($this->wren, $conversation))
        ->toThrow(HttpException::class);
    expect(fn () => app(ConversationRepair::class)->close($this->wren, $conversation))
        ->toThrow(HttpException::class);

    messagingBlock($this->rowan, $this->ash);
    $this->actingAs($this->ash->user);
    expect(fn () => app(ConversationRepair::class)->start($this->ash, $conversation))
        ->toThrow(HttpException::class);
    expect(DB::table('coven_conversation_repairs')->count())->toBe(0);
});

it('accepts a request when you reply', function () {
    $conversation = messagingSend($this->ash, $this->rowan, 'Hello there.')->conversation_id;

    $this->actingAs($this->rowan->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->set('body', 'Hi! Nice to meet you.')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('body', '');

    expect(app(Inbox::class)->for($this->rowan)->first()->isRequest)->toBeFalse();
});

it('removes a request without telling the sender', function () {
    $conversation = messagingSend($this->ash, $this->rowan, 'Buy my course.')->conversation_id;

    $this->actingAs($this->rowan->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->call('ignore')
        ->assertRedirect(route('coven.messages', ['box' => 'requests']));

    expect(app(Inbox::class)->for($this->rowan))->toBeEmpty()
        ->and(app(Inbox::class)->for($this->ash))->toHaveCount(1);

    $this->get('/messages/'.$conversation)->assertNotFound();
});

it('starts a first message from a profile and reuses the conversation after', function () {
    $this->actingAs($this->ash->user)
        ->get('/@rowan')
        ->assertSee(route('coven.messages.new.to', ['handle' => 'rowan']));

    $this->get('/messages/new/rowan')->assertOk()->assertSee('Say hello to Rowan');

    Livewire::test(Conversation::class, ['handle' => 'rowan'])
        ->set('body', 'First message')
        ->call('send')
        ->assertHasNoErrors();

    $conversation = Message::query()->sole()->conversation_id;

    Livewire::test(Conversation::class, ['handle' => 'rowan'])
        ->assertRedirect(route('coven.messages.show', ['conversation' => $conversation]));

    app(Messenger::class)->startWith($this->ash, $this->rowan, 'Second message');

    expect(DB::table('social_conversations')->count())->toBe(1)
        ->and(Message::query()->count())->toBe(2);
});

it('does not offer a message button on your own profile', function () {
    $this->actingAs($this->ash->user)
        ->get('/@ash')
        ->assertDontSee(route('coven.messages.new.to', ['handle' => 'ash']));
});

it('shows the conversation with its messages and marks it read', function () {
    messagingFollow($this->rowan, $this->ash);
    $conversation = messagingSend($this->ash, $this->rowan, "Line one\nhttps://example.org/help <b>bold</b>")->conversation_id;

    $this->actingAs($this->rowan->user)
        ->get('/messages/'.$conversation)
        ->assertOk()
        ->assertSee('Ash Reed')
        ->assertSee('Line one')
        ->assertSee('href="https://example.org/help"', false)
        ->assertSee('&lt;b&gt;bold&lt;/b&gt;', false)
        ->assertDontSee('<b>bold</b>', false);

    expect(app(Inbox::class)->unreadCount($this->rowan))->toBe(0);
});

it('counts a conversation as read once you reply', function () {
    messagingFollow($this->rowan, $this->ash);
    messagingFollow($this->ash, $this->rowan);
    $conversation = messagingSend($this->ash, $this->rowan, 'Coffee Saturday?')->conversation_id;

    $this->travel(1)->minutes();
    $this->actingAs($this->rowan->user);
    app(Messenger::class)->send($this->rowan, $conversation, 'Yes please.');

    expect(app(Inbox::class)->unreadCount($this->rowan))->toBe(0)
        ->and(app(Inbox::class)->unreadCount($this->ash))->toBe(1);
});

it('stores message text encrypted', function () {
    messagingSend($this->ash, $this->rowan, 'Something private');

    $row = DB::table('social_messages')->sole();

    expect($row->body)->toBeNull()
        ->and($row->encrypted_body)->not->toBeNull()
        ->and(Message::query()->sole()->displayBody())->toBe('Something private');
});

it('keeps other people’s conversations private', function () {
    $conversation = messagingSend($this->ash, $this->rowan, 'Just us')->conversation_id;

    $this->actingAs($this->wren->user)->get('/messages/'.$conversation)->assertNotFound();

    $this->actingAs($this->wren->user);
    expect(fn () => app(Messenger::class)->send($this->wren, $conversation, 'Let me in'))
        ->toThrow(HttpException::class);
});

it('closes conversations across a block, in both directions', function () {
    $conversation = messagingSend($this->ash, $this->rowan, 'Hello')->conversation_id;
    messagingBlock($this->rowan, $this->ash);

    expect(app(Inbox::class)->for($this->ash))->toBeEmpty()
        ->and(app(Inbox::class)->for($this->rowan))->toBeEmpty();

    $this->actingAs($this->ash->user)->get('/messages/'.$conversation)->assertNotFound();
    $this->get('/messages/new/rowan')->assertNotFound();

    expect(fn () => app(Messenger::class)->send($this->ash, $conversation, 'Why?'))
        ->toThrow(MessagingRefused::class);

    // Even the messaging module's own action, as its API uses it, is refused.
    expect(fn () => app(SendMessage::class)->handle($this->ash, $conversation, 'Around the side'))
        ->toThrow(HttpException::class);
    expect(Message::query()->count())->toBe(1);
});

it('lets you block from a conversation', function () {
    $conversation = messagingSend($this->ash, $this->rowan, 'Hello')->conversation_id;

    $this->actingAs($this->rowan->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->call('block')
        ->assertRedirect(route('coven.messages'));

    expect(Block::query()->where('source_profile_id', $this->rowan->getKey())->exists())->toBeTrue();
});

it('mutes a conversation out of the unread count', function () {
    messagingFollow($this->rowan, $this->ash);
    $conversation = messagingSend($this->ash, $this->rowan, 'Ping')->conversation_id;

    $this->actingAs($this->rowan->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->call('toggleMute')
        ->assertSee('Muted');

    messagingSend($this->ash, $this->rowan, 'Ping again');

    expect(app(Inbox::class)->unreadCount($this->rowan))->toBe(0)
        ->and(app(Inbox::class)->for($this->rowan)->first()->muted)->toBeTrue();

    $this->actingAs($this->rowan->user);
    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->call('toggleMute')
        ->assertSee('Conversation unmuted.');
});

it('lets you delete your own messages but not anyone else’s', function () {
    $message = messagingSend($this->ash, $this->rowan, 'Oops, wrong person');

    $this->actingAs($this->rowan->user);
    expect(fn () => app(Messenger::class)->delete($this->rowan, $message->conversation_id, $message->getKey()))
        ->toThrow(HttpException::class);

    $this->actingAs($this->ash->user);
    Livewire::test(Conversation::class, ['conversation' => $message->conversation_id])
        ->call('deleteMessage', $message->getKey())
        ->assertSee('Message removed')
        ->assertDontSee('Oops, wrong person');
});

it('reports a message to the moderators once', function () {
    $message = messagingSend($this->ash, $this->rowan, 'Something worrying');

    $this->actingAs($this->rowan->user);
    Livewire::test(Conversation::class, ['conversation' => $message->conversation_id])
        ->call('report', $message->getKey(), 'worried')
        ->assertSee('A moderator will look at this message.')
        ->call('report', $message->getKey(), 'worried')
        ->assertSee('You have already reported this message.');

    $report = Report::query()->sole();
    expect($report->target_type)->toBe('message')
        ->and($report->target_id)->toBe($message->getKey())
        ->and($report->target_author_profile_id)->toBe($this->ash->getKey())
        ->and($report->reason)->toBe('worried')
        ->and($report->priority)->toBe('urgent')
        ->and($report->snapshot)->toBe(['conversation' => $message->conversation_id]);

    // Your own messages are not yours to report.
    $this->actingAs($this->ash->user);
    expect(fn () => app(Messenger::class)->report($this->ash, $message->conversation_id, $message->getKey(), 'spam'))
        ->toThrow(HttpException::class);
});

it('paces message requests to people outside your circle', function () {
    config(['coven.messages.requests_per_day' => 1]);

    messagingSend($this->ash, $this->rowan, 'Hello Rowan');

    expect(fn () => messagingSend($this->ash, $this->wren, 'Hello Wren'))
        ->toThrow(MessagingRefused::class, 'message requests today');
});

it('paces fast sending with a gentle message', function () {
    config(['coven.messages.per_minute' => 1]);
    messagingFollow($this->rowan, $this->ash);
    $conversation = messagingSend($this->ash, $this->rowan, 'One')->conversation_id;

    Livewire::test(Conversation::class, ['conversation' => $conversation])
        ->set('body', 'Two')
        ->call('send')
        ->assertHasErrors('body')
        ->assertSee('very quickly');
});

it('refuses empty and overlong messages', function () {
    config(['coven.messages.max_length' => 10]);
    $this->actingAs($this->ash->user);

    Livewire::test(Conversation::class, ['handle' => 'rowan'])
        ->set('body', '   ')
        ->call('send')
        ->assertHasErrors('body')
        ->set('body', 'This is far too long')
        ->call('send')
        ->assertSee('a little long');

    expect(Message::query()->count())->toBe(0);
});

it('suggests your circle when starting a new message and searches everyone else', function () {
    messagingFollow($this->ash, $this->rowan);

    $this->actingAs($this->ash->user);

    Livewire::test(NewMessage::class)
        ->assertSee('People you know')
        ->assertSee('Rowan Moon')
        ->assertDontSee('Wren Hale')
        ->set('query', 'wren')
        ->assertSee('Wren Hale')
        ->assertSee(route('coven.messages.new.to', ['handle' => 'wren']));
});

it('puts the unread count on the Messages icon', function () {
    messagingFriends($this->rowan, $this->ash);
    messagingSend($this->ash, $this->rowan, 'Hi');

    $this->actingAs($this->rowan->user)
        ->get('/home')
        ->assertSee(route('coven.messages'))
        ->assertSee('Messages, 1 new');
});

it('sends the old conversations page to messages', function () {
    $this->actingAs($this->ash->user)
        ->get('/app/conversations')
        ->assertRedirect(route('coven.messages'));
});

it('shows times the way people say them', function () {
    Carbon::setTestNow('2026-12-10 15:00:00');

    expect(Presenter::shortTime(now()->setTime(9, 5)))->toBe('9:05 AM')
        ->and(Presenter::shortTime(now()->subDays(2)))->toBe('Tue')
        ->and(Presenter::shortTime(now()->subMonths(2)))->toBe('Oct 10')
        ->and(Presenter::shortTime(now()->subYear()))->toBe('Dec 10, 2025')
        ->and(Presenter::day(now()))->toBe('Today')
        ->and(Presenter::day(now()->subDay()))->toBe('Yesterday');

    Carbon::setTestNow();
});

it('places people in the four privacy levels', function () {
    $sage = messagingMember('Sage Park', 'sage');
    $fern = messagingMember('Fern Day', 'fern');

    // Ash and Rowan are friends, and so are Rowan and Wren. Sage is in Ash's Circle.
    messagingFriends($this->ash, $this->rowan);
    messagingFriends($this->wren, $this->rowan);
    messagingCircle($this->ash, $sage);

    $tiers = app(Closeness::class)->among((string) $this->ash->getKey(), [
        (string) $this->rowan->getKey(), (string) $sage->getKey(), (string) $this->wren->getKey(), (string) $fern->getKey(),
    ]);

    expect(array_values($tiers))->toBe([Closeness::FRIENDS, Closeness::CIRCLE, Closeness::FRIENDS_OF_FRIENDS, Closeness::OTHERS]);
});

it('holds friends of friends as requests by default', function () {
    messagingFriends($this->ash, $this->rowan);
    messagingFriends($this->rowan, $this->wren);

    messagingSend($this->wren, $this->ash, 'Rowan said I should say hi.');

    expect(app(Inbox::class)->for($this->ash)->first()->isRequest)->toBeTrue();
});

it('lets members open their inbox to everyone', function () {
    app(MessagePreferences::class)->set((string) $this->rowan->getKey(), Closeness::OTHERS, MessagePreferences::DIRECT);

    messagingSend($this->ash, $this->rowan, 'Hello stranger');

    expect(app(Inbox::class)->for($this->rowan)->first()->isRequest)->toBeFalse();
});

it('lets members turn off first messages from a level, everywhere', function () {
    app(MessagePreferences::class)->set((string) $this->rowan->getKey(), Closeness::OTHERS, MessagePreferences::OFF);

    $this->actingAs($this->ash->user)
        ->get('/@rowan')
        ->assertOk()
        ->assertDontSee(route('coven.messages.new.to', ['handle' => 'rowan']));
    $this->get('/messages/new/rowan')->assertNotFound();

    Livewire::test(NewMessage::class)->set('query', 'rowan')->assertDontSee('Rowan Moon');

    expect(fn () => app(Messenger::class)->startWith($this->ash, $this->rowan, 'Hi'))
        ->toThrow(MessagingRefused::class);
});

it('keeps an accepted conversation open after turning a level off', function () {
    $conversation = messagingSend($this->ash, $this->rowan, 'Hello')->conversation_id;

    $this->actingAs($this->rowan->user);
    app(Messenger::class)->send($this->rowan, $conversation, 'Hi back');
    app(MessagePreferences::class)->set((string) $this->rowan->getKey(), Closeness::OTHERS, MessagePreferences::OFF);

    $this->actingAs($this->ash->user);
    app(Messenger::class)->send($this->ash, $conversation, 'Still here');

    expect(Message::query()->count())->toBe(3);
});

it('refuses a message the recipient turned off, even through the module API', function () {
    $conversation = messagingSend($this->ash, $this->rowan, 'Hello')->conversation_id;
    app(MessagePreferences::class)->set((string) $this->rowan->getKey(), Closeness::OTHERS, MessagePreferences::OFF);

    $this->actingAs($this->ash->user);
    expect(fn () => app(Messenger::class)->send($this->ash, $conversation, 'Again'))
        ->toThrow(MessagingRefused::class, 'aren’t taking messages');
    expect(fn () => app(SendMessage::class)->handle($this->ash, $conversation, 'Around the side'))
        ->toThrow(HttpException::class);
});

it('saves message settings as they change', function () {
    $this->actingAs($this->ash->user)
        ->get('/messages/settings')
        ->assertOk()
        ->assertSee('Who can message you')
        ->assertSee('Friends of friends');

    Livewire::test(MessageSettings::class)
        ->assertSet('choices', MessagePreferences::DEFAULTS)
        ->call('choose', Closeness::OTHERS, MessagePreferences::OFF)
        ->assertSee('Saved');

    expect(app(MessagePreferences::class)->for((string) $this->ash->getKey())[Closeness::OTHERS])->toBe(MessagePreferences::OFF);

    Livewire::test(MessageSettings::class)
        ->call('choose', Closeness::FRIENDS, MessagePreferences::REQUEST);

    expect(app(MessagePreferences::class)->for((string) $this->ash->getKey()))
        ->toMatchArray([Closeness::OTHERS => MessagePreferences::OFF, Closeness::FRIENDS => MessagePreferences::REQUEST]);

    expect(fn () => app(MessagePreferences::class)->set((string) $this->ash->getKey(), 'everyone', 'yes'))
        ->toThrow(HttpException::class);
});

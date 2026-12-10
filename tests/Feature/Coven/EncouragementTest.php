<?php

use App\Models\GroupDiscussion;
use App\Models\User;
use bu\Social\Encouragement\CheckIns;
use bu\Social\Encouragement\Feeling;
use bu\Social\Encouragement\GentleNotifications;
use bu\Social\Encouragement\Models\CheckIn;
use bu\Social\Encouragement\Models\KindWord;
use bu\Social\Encouragement\Models\Reflection;
use bu\Social\Encouragement\Models\ReplyWishTag;
use bu\Social\Encouragement\Models\WarmThought;
use bu\Social\Encouragement\ReplyWish;
use bu\Social\Encouragement\ReplyWishes;
use bu\Social\Livewire\CheckInCard;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Discussion;
use bu\Social\Livewire\Group;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\Journal;
use bu\Social\Livewire\KindWords;
use bu\Social\Livewire\MemberProfile;
use bu\Social\Livewire\Notifications;
use bu\Social\Livewire\Post;
use bu\Social\Livewire\ReflectionCard;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Friendships;
use bu\Social\Privacy\Level;
use bu\Social\Safety\Mutes;
use bu\Social\Support\Navigation;
use Database\Seeders\StarterGroupsSeeder;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** @return array{User, Profile} */
function encouragementMember(string $name): array
{
    $user = buMember($name);

    test()->actingAs($user);

    return [$user, app(GetProfile::class)->forUser($user->getKey())];
}

function encouragementPost(User $author, string $body, ?string $wish = null, string $audience = 'public'): Publication
{
    Livewire::actingAs($author)->test(Composer::class)
        ->set('body', $body)->set('audience', $audience)->set('wish', $wish)
        ->call('publish')->assertHasNoErrors();

    // Posts made in the same second share created_at and ids are not sequential, so find this one by its words.
    return Publication::query()->where('body', $body)->latest('created_at')->firstOrFail();
}

beforeEach(function () {
    [$this->writerUser, $this->writer] = encouragementMember('Rowan Ash');
    [$this->friendUser, $this->friend] = encouragementMember('Ana Bell');
    [$this->otherUser, $this->other] = encouragementMember('Ben Cole');

    foreach ([[$this->friendUser, $this->friend], [$this->otherUser, $this->other]] as [$user, $reader]) {
        $this->actingAs($user);
        app(CreateRelationship::class)->follow($reader, $this->writer);
        app(Friendships::class)->request($reader, $this->writer);
        app(Friendships::class)->accept($this->writer, $reader);
    }

    // Becoming friends notifies people; these tests are about what comes after.
    SocialNotification::query()->delete();
});

describe('how to respond', function () {
    it('keeps the writer’s wish with the post and shows it to readers', function () {
        $post = encouragementPost($this->writerUser, 'Rough day, honestly.', 'listening');

        expect(app(ReplyWishes::class)->of(ReplyWishes::POST, $post->getKey()))->toBe(ReplyWish::Listening);

        Livewire::actingAs($this->friendUser)->test(Home::class)
            ->assertSee('Rough day, honestly.')->assertSee('Just listening');

        Livewire::actingAs($this->friendUser)->test(Post::class, ['post' => $post->getKey()])
            ->assertSee('Rowan Ash would like to be heard, not fixed.')
            ->assertSee('No fixing needed. Let them know you heard them…');
    });

    it('leaves the wish off a note to yourself and off a post that has none', function () {
        $note = encouragementPost($this->writerUser, 'Just for me.', 'advice', 'private');
        $plain = encouragementPost($this->writerUser, 'Nothing in particular.');

        expect(ReplyWishTag::query()->count())->toBe(0);

        Livewire::actingAs($this->friendUser)->test(Post::class, ['post' => $plain->getKey()])
            ->assertDontSee('would like to be heard')->assertSee('Say something kind…');
        expect($note->audience)->toBe('private');
    });

    it('rejects a wish that is not one of the three', function () {
        Livewire::actingAs($this->writerUser)->test(Composer::class)
            ->set('body', 'Hello')->set('wish', 'compete')->call('publish')->assertHasErrors('wish');
    });

    it('lets only the writer change or clear the wish', function () {
        $post = encouragementPost($this->writerUser, 'Good news!', 'advice');

        Livewire::actingAs($this->writerUser)->test(Post::class, ['post' => $post->getKey()])
            ->call('setWish', 'celebrate')->assertSee('Celebrate with me');
        expect(app(ReplyWishes::class)->of(ReplyWishes::POST, $post->getKey()))->toBe(ReplyWish::Celebrate);

        Livewire::actingAs($this->writerUser)->test(Post::class, ['post' => $post->getKey()])->call('setWish', 'celebrate');
        expect(app(ReplyWishes::class)->of(ReplyWishes::POST, $post->getKey()))->toBeNull();

        Livewire::actingAs($this->friendUser)->test(Post::class, ['post' => $post->getKey()])
            ->call('setWish', 'listening')->assertForbidden();
    });

    it('works for group discussions, and goes when the discussion goes', function () {
        $this->seed(StarterGroupsSeeder::class);
        $group = Community::query()->where('slug', 'small-wins')->firstOrFail();
        foreach ([$this->writer, $this->friend] as $profile) {
            Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $profile->getKey(), 'status' => 'active']);
        }

        Livewire::actingAs($this->writerUser)->test(Group::class, ['group' => 'small-wins'])
            ->set('draftTitle', 'I finished the course')->set('draftBody', 'Took a year.')->set('draftWish', 'celebrate')
            ->call('startDiscussion')->assertHasNoErrors();
        $discussion = GroupDiscussion::query()->latest('id')->firstOrFail();

        Livewire::actingAs($this->friendUser)->test(Discussion::class, ['group' => 'small-wins', 'discussion' => (string) $discussion->getKey()])
            ->assertSee('Rowan Ash has something good to share.')->assertSee('Celebrate with them…');
        Livewire::actingAs($this->friendUser)->test(Group::class, ['group' => 'small-wins'])->assertSee('Celebrate with me');
        Livewire::actingAs($this->friendUser)->test(Home::class)->assertSee('Celebrate with me');

        Livewire::actingAs($this->writerUser)->test(Discussion::class, ['group' => 'small-wins', 'discussion' => (string) $discussion->getKey()])
            ->call('edit')->assertSet('draftWish', 'celebrate')
            ->set('draftWish', null)->call('save')->assertHasNoErrors();
        expect(app(ReplyWishes::class)->of(ReplyWishes::DISCUSSION, (string) $discussion->getKey()))->toBeNull();

        app(ReplyWishes::class)->set(ReplyWishes::DISCUSSION, (string) $discussion->getKey(), ReplyWish::Advice);
        Livewire::actingAs($this->friendUser)->test(Discussion::class, ['group' => 'small-wins', 'discussion' => (string) $discussion->getKey()])
            ->call('thinkingOfYou');
        $discussion->delete();

        expect(ReplyWishTag::query()->count())->toBe(0)->and(WarmThought::query()->count())->toBe(0);
    });
});

describe('thinking of you', function () {
    it('reaches only the writer, by name, gathered into one notification a day', function () {
        $post = encouragementPost($this->writerUser, 'Hospital tomorrow.');

        Livewire::actingAs($this->friendUser)->test(Home::class)->call('thinkingOfYou', $post->getKey());
        Livewire::actingAs($this->friendUser)->test(Home::class)->call('thinkingOfYou', $post->getKey());
        Livewire::actingAs($this->otherUser)->test(Post::class, ['post' => $post->getKey()])->call('thinkingOfYou', $post->getKey());

        expect(WarmThought::query()->count())->toBe(2);
        $notifications = SocialNotification::query()->where('profile_id', $this->writer->getKey())->where('kind', GentleNotifications::THINKING_OF_YOU)->get();
        expect($notifications)->toHaveCount(1)
            ->and($notifications->first()->payload['senders'])->toBe([(string) $this->friend->getKey(), (string) $this->other->getKey()]);

        Livewire::actingAs($this->writerUser)->test(Home::class)
            ->assertSee('Ana Bell and Ben Cole are thinking of you.')->assertSee('Only you can see this.');
        Livewire::actingAs($this->friendUser)->test(Home::class)
            ->assertDontSee('are thinking of you.')->assertSee('Sent');

        Livewire::actingAs($this->writerUser)->test(Notifications::class)
            ->assertSee('Ana Bell and Ben Cole are thinking of you.')->assertSee('Nothing to do. Just something to know.');
    });

    it('is not offered on your own post, and not sent across a block', function () {
        $post = encouragementPost($this->writerUser, 'Long week.');

        Livewire::actingAs($this->writerUser)->test(Home::class)->assertDontSee('Thinking of you');

        $this->writer->blockedProfiles()->attach($this->friend->getKey());
        Livewire::actingAs($this->friendUser)->test(Home::class)->call('thinkingOfYou', $post->getKey());
        expect(WarmThought::query()->count())->toBe(0);
    });

    it('hides a thought from someone the writer later blocks', function () {
        $post = encouragementPost($this->writerUser, 'Thinking out loud.');
        Livewire::actingAs($this->friendUser)->test(Home::class)->call('thinkingOfYou', $post->getKey());

        $this->writer->blockedProfiles()->attach($this->friend->getKey());

        Livewire::actingAs($this->writerUser)->test(Home::class)->assertDontSee('is thinking of you.');
        Livewire::actingAs($this->writerUser)->test(Notifications::class)->assertDontSee('Ana Bell')->assertSee('All quiet');
    });

    it('stays quiet from someone the writer muted, and comes back if they unmute', function () {
        $post = encouragementPost($this->writerUser, 'Small steps.');
        app(Mutes::class)->muteProfile($this->writer, $this->friend);

        Livewire::actingAs($this->friendUser)->test(Home::class)->call('thinkingOfYou', $post->getKey());

        expect(WarmThought::query()->count())->toBe(1)
            ->and(SocialNotification::query()->where('profile_id', $this->writer->getKey())->count())->toBe(0);
        Livewire::actingAs($this->writerUser)->test(Home::class)->assertDontSee('is thinking of you.');

        app(Mutes::class)->unmute($this->writer, 'profile', (string) $this->friend->getKey());
        Livewire::actingAs($this->writerUser)->test(Home::class)->assertSee('Ana Bell is thinking of you.');
    });

    it('drops a muted sender from notifications already gathered', function () {
        $post = encouragementPost($this->writerUser, 'One more day.');
        Livewire::actingAs($this->friendUser)->test(Home::class)->call('thinkingOfYou', $post->getKey());
        Livewire::actingAs($this->otherUser)->test(Home::class)->call('thinkingOfYou', $post->getKey());

        app(Mutes::class)->muteProfile($this->writer, $this->friend);

        Livewire::actingAs($this->writerUser)->test(Notifications::class)
            ->assertSee('Ben Cole is thinking of you.')->assertDontSee('Ana Bell');
    });

    it('can be sent from a profile once a day', function () {
        Livewire::actingAs($this->friendUser)->test(MemberProfile::class, ['handle' => $this->writer->handle])
            ->assertSee('Thinking of you')->call('warmThought')->call('warmThought');

        expect(WarmThought::query()->whereNull('subject_type')->count())->toBe(1);

        $this->travel(25)->hours();
        Livewire::actingAs($this->friendUser)->test(MemberProfile::class, ['handle' => $this->writer->handle])->call('warmThought');
        expect(WarmThought::query()->whereNull('subject_type')->count())->toBe(2);
    });
});

describe('kind words', function () {
    it('keeps a muted sender’s notes out of sight without telling them', function () {
        app(Mutes::class)->muteProfile($this->writer, $this->friend);

        Livewire::actingAs($this->friendUser)->test(MemberProfile::class, ['handle' => $this->writer->handle])
            ->set('kindWord', 'You did well.')->call('sendKindWord')->assertHasNoErrors()->assertDispatched('bu-kind-word-sent');

        expect(KindWord::query()->count())->toBe(1)
            ->and(SocialNotification::query()->where('profile_id', $this->writer->getKey())->count())->toBe(0);
        Livewire::actingAs($this->writerUser)->test(KindWords::class)->assertDontSee('You did well.');

        app(Mutes::class)->unmute($this->writer, 'profile', (string) $this->friend->getKey());
        Livewire::actingAs($this->writerUser)->test(KindWords::class)->assertSee('You did well.');
    });

    it('are kept for the recipient alone, and can be let go', function () {
        Livewire::actingAs($this->friendUser)->test(MemberProfile::class, ['handle' => $this->writer->handle])
            ->set('kindWord', 'Thank you for checking in on me last week.')
            ->call('sendKindWord')->assertHasNoErrors()->assertDispatched('bu-kind-word-sent');

        $note = KindWord::query()->firstOrFail();
        expect($note->recipient_profile_id)->toBe($this->writer->getKey());

        Livewire::actingAs($this->writerUser)->test(Notifications::class)->assertSee('Ana Bell sent you a kind word.');
        Livewire::actingAs($this->writerUser)->test(KindWords::class)
            ->assertSee('Thank you for checking in on me last week.')->assertSee('New');
        expect($note->fresh()->read_at)->not->toBeNull();

        Livewire::actingAs($this->otherUser)->test(KindWords::class)->assertDontSee('Thank you for checking in')->call('letGo', $note->getKey());
        expect(KindWord::query()->count())->toBe(1);

        Livewire::actingAs($this->writerUser)->test(KindWords::class)->call('letGo', $note->getKey())->assertSee('Nothing here yet');
        expect(KindWord::query()->count())->toBe(0);
    });

    it('need words, stay short, and cannot be sent to yourself', function () {
        Livewire::actingAs($this->friendUser)->test(MemberProfile::class, ['handle' => $this->writer->handle])
            ->set('kindWord', '   ')->call('sendKindWord')->assertHasErrors('kindWord')
            ->set('kindWord', str_repeat('a', 501))->call('sendKindWord')->assertHasErrors('kindWord');

        Livewire::actingAs($this->writerUser)->test(MemberProfile::class, ['handle' => $this->writer->handle])
            ->assertDontSee('Send a kind word')->assertSee('Your kind words')
            ->set('kindWord', 'Hi me')->call('sendKindWord')->assertHasErrors('kindWord');

        expect(KindWord::query()->count())->toBe(0);
    });

    it('are limited each day and refused across a block', function () {
        config(['bu.encouragement.kind_words_per_day' => 1]);
        $test = Livewire::actingAs($this->friendUser)->test(MemberProfile::class, ['handle' => $this->writer->handle]);
        $test->set('kindWord', 'One')->call('sendKindWord')->assertHasNoErrors();
        $test->set('kindWord', 'Two')->call('sendKindWord')->assertHasErrors('kindWord');

        $this->other->blockedProfiles()->attach($this->writer->getKey());
        Livewire::actingAs($this->otherUser)->test(MemberProfile::class, ['handle' => $this->writer->handle])->assertNotFound();

        expect(KindWord::query()->count())->toBe(1);
    });
});

describe('check-ins', function () {
    it('shows check-ins by month and opens and removes the selected day while keeping reflections in a list', function () {
        $this->travelTo(now()->setDate(2024, 3, 1)->setTime(12, 0));
        $march = CheckIn::query()->create([
            'profile_id' => $this->writer->getKey(), 'checked_in_on' => '2024-03-01',
            'feeling' => Feeling::Peaceful, 'note' => 'A March note',
        ]);
        $february = CheckIn::query()->create([
            'profile_id' => $this->writer->getKey(), 'checked_in_on' => '2024-02-29',
            'feeling' => Feeling::Hopeful, 'note' => 'A leap day note',
        ]);
        Reflection::query()->create([
            'profile_id' => $this->writer->getKey(), 'week_of' => '2024-02-26',
            'prompt' => 'Looking back', 'body' => 'A weekly reflection',
        ]);

        Livewire::actingAs($this->writerUser)->test(Journal::class)
            ->assertSee('A March note')->assertSee('A leap day note')
            ->set('calendarView', true)->assertSee('March 2024')->assertSee('A weekly reflection')
            ->assertDontSee('A March note')->assertDontSee('A leap day note')
            ->call('selectCheckIn', $march->getKey())->assertSee('A March note')
            ->call('previousMonth')->assertSee('February 2024')->assertDontSee('A March note')
            ->call('selectCheckIn', $february->getKey())->assertSee('A leap day note')
            ->call('forgetCheckIn', $february->getKey())->assertDontSee('A leap day note')
            ->assertSee('No check-ins this month.')
            ->call('nextMonth')->assertSee('March 2024')
            ->set('calendarView', false)->assertSee('A March note')->assertSee('A weekly reflection');

        $this->assertModelMissing($february);
        $this->assertModelExists($march);
    });

    it('never opens or removes another member’s calendar check-in', function () {
        $this->travelTo(now()->setDate(2024, 1, 15)->setTime(12, 0));
        $otherCheckIn = CheckIn::query()->create([
            'profile_id' => $this->friend->getKey(), 'checked_in_on' => '2024-01-15',
            'feeling' => Feeling::Heavy, 'note' => 'Someone else’s private note',
        ]);

        Livewire::actingAs($this->writerUser)->test(Journal::class)
            ->set('calendarView', true)->assertDontSee('Someone else’s private note')
            ->call('selectCheckIn', $otherCheckIn->getKey())->assertNotFound();

        Livewire::actingAs($this->writerUser)->test(Journal::class)
            ->set('calendarView', true)->call('forgetCheckIn', $otherCheckIn->getKey());
        $this->assertModelExists($otherCheckIn);
    });

    it('can find check-ins older than the list limit across a year boundary', function () {
        $this->travelTo(now()->setDate(2024, 3, 10)->setTime(12, 0));
        $entries = [];
        for ($daysAgo = 0; $daysAgo <= 100; $daysAgo++) {
            $entries[] = [
                'profile_id' => $this->writer->getKey(),
                'checked_in_on' => now()->subDays($daysAgo)->toDateString(),
                'feeling' => 'peaceful',
                'note' => $daysAgo === 100 ? 'An older note' : null,
            ];
        }
        CheckIn::query()->insert($entries);
        $old = CheckIn::query()->where('profile_id', $this->writer->getKey())->where('note', 'An older note')->sole();

        Livewire::actingAs($this->writerUser)->test(Journal::class)
            ->assertDontSee('An older note')
            ->set('calendarView', true)->call('previousMonth')->call('previousMonth')->call('previousMonth')
            ->assertSee('December 2023')->call('selectCheckIn', $old->getKey())->assertSee('An older note');
    });

    it('are private, one a day, and can be changed', function () {
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
            ->assertSee('Checking In With Yourself')->assertSee('Just for you. Nobody else sees this.')
            ->call('save')->assertHasErrors('feeling')
            ->call('choose', 'tired')->set('note', 'Slept badly')->call('save')->assertHasNoErrors()
            ->assertSee('Rest counts.')
            ->call('change')->assertSet('feeling', 'tired')->assertSet('note', 'Slept badly')
            ->call('choose', 'peaceful')->call('save');

        expect(CheckIn::query()->count())->toBe(1)
            ->and(CheckIn::query()->first()->feeling->value)->toBe('peaceful');

        $this->actingAs($this->friendUser)->get(route('bu.reflections'))->assertOk()->assertDontSee('Slept badly');
    });

    it('can be skipped for the day or turned off', function () {
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)->call('notToday')->assertDontSee('Checking In With Yourself');
        $this->travel(1)->day();
        session()->flush();
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)->assertSee('Checking In With Yourself')
            ->call('hideCheckIns')->assertDontSee('Checking In With Yourself');

        Livewire::actingAs($this->writerUser)->test(Journal::class)->assertSet('checkInCard', false)->set('checkInCard', true);
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)->assertSee('Checking In With Yourself');
    });

    it('offers to ask for company on a harder day, without sharing the note', function () {
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
            ->call('choose', 'peaceful')->call('save')->assertDontSee('Ask for company')
            ->call('askForCompany')->assertStatus(422);

        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
            ->call('change')->call('choose', 'heavy')->set('note', 'private detail')->call('save')
            ->assertSee('Ask for company')
            ->call('askForCompany')->assertDispatched('bu-post-published')->call('askForCompany');

        $posts = Publication::query()->where('author_profile_id', $this->writer->getKey())->get();
        expect($posts)->toHaveCount(1)
            ->and($posts->first()->body)->toBe('I could use some company today.')
            ->and($posts->first()->audience)->toBe('friends')
            ->and(app(ReplyWishes::class)->of(ReplyWishes::POST, $posts->first()->getKey()))->toBe(ReplyWish::Listening);

        Livewire::actingAs($this->friendUser)->test(Home::class)
            ->assertSee('I could use some company today.')->assertSee('Just listening')->assertDontSee('private detail');
    });

    it('can decline company for the day without sharing or hiding the check-in', function () {
        app(CheckIns::class)->record($this->writer, Feeling::Heavy, 'private detail');
        app(CheckIns::class)->record($this->friend, Feeling::Tired, null);

        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
            ->assertSee('Want some company?')->assertSee('No, thanks')
            ->call('declineCompany')->assertSee('Only you see this')->assertDontSee('Want some company?');

        session()->flush();
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
            ->assertDontSee('Want some company?')
            ->call('change')->call('save')->assertDontSee('Want some company?');
        Livewire::actingAs($this->friendUser)->test(CheckInCard::class)->assertSee('Want some company?');

        expect(Publication::query()->where('author_profile_id', $this->writer->getKey())->count())->toBe(0)
            ->and(CheckIn::query()->where('profile_id', $this->writer->getKey())->firstOrFail()->note)->toBe('private detail');

        $this->travel(1)->day();
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
            ->call('choose', 'heavy')->call('save')->assertSee('Want some company?');
    });

    it('cannot decline company without an eligible unshared check-in', function () {
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)->call('declineCompany')->assertNotFound();

        app(CheckIns::class)->record($this->writer, Feeling::Peaceful, null);
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)->call('declineCompany')->assertStatus(422);

        app(CheckIns::class)->record($this->writer, Feeling::Heavy, null);
        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
            ->call('askForCompany')->call('declineCompany')->assertStatus(422);
    });

    it('lets the writer choose who to ask, starting with their Circle when they have one', function () {
        [$strangerUser] = encouragementMember('Cy Dale');
        [$closeUser, $close] = encouragementMember('Dee Fox');
        app(Circle::class)->add($this->writer, $close);
        app(CheckIns::class)->record($this->writer, Feeling::Heavy, 'private detail');

        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
            ->assertSet('companyAudience', 'circle')
            ->assertSee('Who to ask')->assertSee('Only the 1 person in your Circle.')
            ->assertSee('This is all that is posted. Your check-in stays private.')
            ->call('askForCompany')->assertHasNoErrors()
            ->assertSee('You asked for company.')->assertSee('Shared with Circle.');

        $post = Publication::query()->where('author_profile_id', $this->writer->getKey())->sole();
        expect($post->audience)->toBe('circle');

        // A Circle needs no follow, and the post still reaches that person's Home.
        Livewire::actingAs($closeUser)->test(Home::class)->assertSee('I could use some company today.');
        Livewire::actingAs($this->friendUser)->test(Home::class)->assertDontSee('I could use some company today.');
        $this->actingAs($strangerUser)->get(route('bu.post', ['post' => $post->getKey()]))->assertNotFound();
    });

    it('can ask everyone, and says plainly how wide that is', function () {
        [$strangerUser] = encouragementMember('Cy Dale');
        app(CheckIns::class)->record($this->writer, Feeling::Tired, null);

        Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
            ->assertSet('companyAudience', 'friends')
            ->assertSee('Your Circle is empty, so nobody would see it.')
            ->assertSee('Anyone with an account here, on your profile. People who follow you see it on Home.')
            ->set('companyAudience', 'public')->call('askForCompany')->assertHasNoErrors()
            ->assertSee('Shared with Everyone.');

        $post = Publication::query()->where('author_profile_id', $this->writer->getKey())->sole();
        expect($post->audience)->toBe('public');

        $this->actingAs($strangerUser)->get(route('bu.post', ['post' => $post->getKey()]))->assertOk()->assertSee('I could use some company today.');
        Livewire::actingAs($strangerUser)->test(Home::class)->assertDontSee('I could use some company today.');
        Livewire::actingAs($this->friendUser)->test(Home::class)->assertSee('I could use some company today.');
    });

    it('refuses an empty Circle, a note to yourself, or a made-up level', function () {
        app(CheckIns::class)->record($this->writer, Feeling::Heavy, null);

        foreach (['circle', 'private', 'nobody'] as $level) {
            Livewire::actingAs($this->writerUser)->test(CheckInCard::class)
                ->set('companyAudience', $level)->call('askForCompany')->assertHasErrors('companyAudience');
        }

        expect(Publication::query()->where('author_profile_id', $this->writer->getKey())->count())->toBe(0);
        expect(fn () => app(CheckIns::class)->askForCompany($this->writer, app(CheckIns::class)->today($this->writer), Level::OnlyMe))
            ->toThrow(HttpException::class);
    });
});

describe('weekly reflection', function () {
    it('is opt-in, offered at the weekend, and kept privately', function () {
        $this->travelTo(now()->next('Sunday')->setTime(10, 0));

        Livewire::actingAs($this->writerUser)->test(ReflectionCard::class)->assertDontSee('Looking back on the week');

        Livewire::actingAs($this->writerUser)->test(Journal::class)->set('weeklyReflection', true);

        Livewire::actingAs($this->writerUser)->test(ReflectionCard::class)
            ->assertSee('Looking back on the week')
            ->call('save')->assertHasErrors('body')
            ->set('body', 'My sister called.')->call('save')->assertHasNoErrors()
            ->assertSee('Saved to your reflections.');

        Livewire::actingAs($this->writerUser)->test(Journal::class)->assertSee('My sister called.');
        Livewire::actingAs($this->friendUser)->test(Journal::class)->assertDontSee('My sister called.');

        $reflection = Reflection::query()->firstOrFail();
        Livewire::actingAs($this->friendUser)->test(Journal::class)->call('forgetReflection', $reflection->getKey());
        expect(Reflection::query()->count())->toBe(1);
        Livewire::actingAs($this->writerUser)->test(Journal::class)->call('forgetReflection', $reflection->getKey());
        expect(Reflection::query()->count())->toBe(0);

        $this->travelTo(now()->next('Wednesday'));
        Livewire::actingAs($this->writerUser)->test(ReflectionCard::class)->assertDontSee('Looking back on the week');
    });

    it('can be skipped for the week', function () {
        $this->travelTo(now()->next('Saturday')->setTime(9, 0));
        Livewire::actingAs($this->writerUser)->test(Journal::class)->set('weeklyReflection', true);

        Livewire::actingAs($this->writerUser)->test(ReflectionCard::class)->call('skipThisWeek')->assertDontSee('Looking back on the week');
    });
});

describe('the shell', function () {
    it('puts the private pages under More and notifications in the shell', function () {
        $this->actingAs($this->writerUser);

        $group = collect(Navigation::directory())->firstWhere('label', 'Just for you');
        expect(array_column($group['items'], 'url'))->toBe([route('bu.invite'), route('bu.kind-words'), route('bu.reflections')]);

        $this->get(route('filament.app.pages.notifications'))->assertRedirect(route('bu.notifications'));
        foreach (['bu.notifications', 'bu.kind-words', 'bu.reflections'] as $route) {
            $this->get(route($route))->assertOk();
        }
    });

    it('describes comments in the shell’s notifications and links to the post', function () {
        $post = encouragementPost($this->writerUser, 'Anyone else up?');
        $this->actingAs($this->friendUser);
        Livewire::actingAs($this->friendUser)->test(Post::class, ['post' => $post->getKey()])->set('reply', 'Me!')->call('postReply');

        Livewire::actingAs($this->writerUser)->test(Notifications::class)
            ->assertSee('Ana Bell commented on your post.')->assertSee(route('bu.post', ['post' => $post->getKey()]), false);
    });
});

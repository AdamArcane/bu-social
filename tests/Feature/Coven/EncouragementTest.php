<?php

use App\Models\User;
use bu\Social\Encouragement\CheckIns;
use bu\Social\Encouragement\Feeling;
use bu\Social\Encouragement\GentleNotifications;
use bu\Social\Encouragement\Models\CheckIn;
use bu\Social\Encouragement\Models\KindWord;
use bu\Social\Encouragement\Models\WarmThought;
use bu\Social\Encouragement\ReplyWish;
use bu\Social\Encouragement\ReplyWishes;
use bu\Social\Livewire\CheckInCard;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\Journal;
use bu\Social\Livewire\KindWords;
use bu\Social\Livewire\MemberProfile;
use bu\Social\Livewire\Notifications;
use bu\Social\Livewire\Post;
use bu\Social\Privacy\Circle;
use bu\Social\Privacy\Friendships;
use bu\Social\Privacy\Level;
use bu\Social\Safety\Mutes;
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

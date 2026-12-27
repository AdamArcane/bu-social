<?php

use App\Actions\Fortify\CreateNewUser;
use App\Models\GroupDiscussion;
use App\Models\User;
use App\Support\StarterGroupAccess;
use bu\Social\Accounts\AccountAction;
use bu\Social\Accounts\AccountRestrictions;
use bu\Social\Accounts\Appeal;
use bu\Social\Accounts\AppealRefused;
use bu\Social\Accounts\Appeals;
use bu\Social\Accounts\BannedEmails;
use bu\Social\Accounts\Restriction;
use bu\Social\Accounts\RestrictionTerms;
use bu\Social\Feed\VisiblePosts;
use bu\Social\Filament\AccountActions\AccountActionResource;
use bu\Social\Filament\AccountActions\Pages\ListAccountActions;
use bu\Social\Filament\Appeals\AppealResource;
use bu\Social\Filament\Appeals\Pages\ListAppeals;
use bu\Social\Filament\Members\MemberResource;
use bu\Social\Filament\Members\Pages\ListMembers;
use bu\Social\Http\Middleware\EnsureNotSuspended;
use bu\Social\Livewire\AccountStatus;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\MemberProfile;
use bu\Social\Livewire\NotificationSettings;
use bu\Social\Livewire\ReportsQueue;
use bu\Social\Livewire\RestrictMember;
use bu\Social\Messaging\Inbox;
use bu\Social\Messaging\MessagingRefused;
use bu\Social\Messaging\Messenger;
use bu\Social\Notifications\ActivityMail;
use bu\Social\Notifications\Alert;
use bu\Social\Notifications\Channel;
use bu\Social\Notifications\ChannelPreferences;
use bu\Social\Notifications\Kind;
use bu\Social\Notifications\PushSubscriptions;
use bu\Social\Privacy\Directory;
use bu\Social\Privacy\Friendships;
use bu\Social\Safety\Moderation;
use bu\Social\Safety\Report;
use bu\Social\Safety\ReportAction;
use bu\Social\Safety\Reports;
use Database\Seeders\StarterGroupsSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function acctMember(string $name, string $handle, ?string $email = null): Profile
{
    $user = User::factory()->create(array_filter(['name' => $name, 'email' => $email, 'onboarding_completed_at' => now(), 'password' => bcrypt('a-good-password')]));
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => 'public']);

    return $profile->fresh(['user']);
}

function acctRestrictedSession(int $userId): Testable
{
    session([EnsureNotSuspended::SESSION_KEY => $userId]);

    return Livewire::test(AccountStatus::class);
}

function acctTerms(string $kind = 'suspension', ?string $endsOn = null): RestrictionTerms
{
    return RestrictionTerms::make($kind, $endsOn ?? now()->addDays(7)->toDateString(), 'Harassed two members in a group.', 'You were unkind to people in a group.');
}

function acctRefused(Closure $call, int $status): void
{
    try {
        $response = $call();
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe($status);

        return;
    }

    $response->assertStatus($status);
}

beforeEach(function () {
    $this->seed(StarterGroupsSeeder::class);
    config(['app.admin_emails' => ['keeper@example.test']]);
    $this->keeper = acctMember('Keeper', 'keeper', 'keeper@example.test');
    $this->ash = acctMember('Ash Reed', 'ash');
    $this->rowan = acctMember('Rowan Moon', 'rowan', 'Rowan@Example.test');
    $this->accounts = app(AccountRestrictions::class);
    Mail::fake();
});

describe('who can act', function () {
    it('is for administrators only', function () {
        acctRefused(fn () => $this->accounts->restrict($this->ash->user, $this->rowan, acctTerms()), 403);

        expect(Restriction::query()->count())->toBe(0)->and($this->rowan->fresh()->lifecycle_state)->toBe('active');
    });

    it('never touches another administrator, or the actor themselves', function () {
        $other = acctMember('Other Admin', 'other', 'second@example.test');
        config(['app.admin_emails' => ['keeper@example.test', 'second@example.test']]);

        acctRefused(fn () => $this->accounts->restrict($this->keeper->user, $other, acctTerms()), 403);
        acctRefused(fn () => $this->accounts->restrict($this->keeper->user, $this->keeper, acctTerms()), 403);

        expect(Restriction::query()->count())->toBe(0);
    });

    it('refuses a second restriction while one is in force', function () {
        $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());

        acctRefused(fn () => $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms('ban')), 409);
    });

    it('needs both reasons, and a future end date for a suspension only', function () {
        expect(fn () => RestrictionTerms::make('suspension', now()->subDay()->toDateString(), 'a', 'b'))->toThrow(HttpException::class)
            ->and(fn () => RestrictionTerms::make('suspension', null, 'a', 'b'))->toThrow(Exception::class)
            ->and(fn () => RestrictionTerms::make('suspension', now()->addDay()->toDateString(), '', 'b'))->toThrow(HttpException::class)
            ->and(fn () => RestrictionTerms::make('suspension', now()->addDay()->toDateString(), 'a', ''))->toThrow(HttpException::class)
            ->and(fn () => RestrictionTerms::make('forever', null, 'a', 'b'))->toThrow(HttpException::class)
            ->and(RestrictionTerms::make('ban', '2030-01-01', 'a', 'b')->endsAt)->toBeNull();
    });

    it('lets only administrators lift', function () {
        $restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());

        acctRefused(fn () => $this->accounts->lift($this->ash->user, $restriction), 403);
        expect($restriction->fresh()->inForce())->toBeTrue();
    });
});

describe('suspending and banning', function () {
    it('signs the member out everywhere, hides them, logs it and emails them', function () {
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            ['id' => 'mine', 'user_id' => $this->rowan->user_id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'theirs', 'user_id' => $this->ash->user_id, 'payload' => '', 'last_activity' => time()],
        ]);
        $this->rowan->user->createToken('phone');
        app(PushSubscriptions::class)->store((string) $this->rowan->getKey(), 'https://push.test/a', 'key', 'auth');
        $remember = $this->rowan->user->fresh()->remember_token;

        $restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms('suspension', '2030-12-14'));

        expect($restriction->kind)->toBe('suspension')
            ->and($restriction->ends_at->toDateString())->toBe('2030-12-14')
            ->and($restriction->email_hash)->toBeNull()
            ->and($this->rowan->fresh()->lifecycle_state)->toBe('suspended')
            ->and(DB::table('sessions')->pluck('id')->all())->toBe(['theirs'])
            ->and($this->rowan->user->tokens()->count())->toBe(0)
            ->and(app(PushSubscriptions::class)->any((string) $this->rowan->getKey()))->toBeFalse()
            ->and($this->rowan->user->fresh()->remember_token)->not->toBe($remember);

        $log = AccountAction::query()->sole();
        expect($log->action)->toBe('suspend')->and($log->actor_user_id)->toBe($this->keeper->user_id)
            ->and($log->reason_private)->toBe('Harassed two members in a group.')->and($log->reason_member)->toBe('You were unkind to people in a group.');

        Mail::assertQueued(ActivityMail::class, fn (ActivityMail $mail) => $mail->alert->kind === Kind::Account
            && str_contains($mail->alert->line, 'paused until December 14, 2030')
            && str_contains((string) $mail->alert->detail, 'You were unkind')
            && str_contains($mail->alert->url, 'signature=')
            && $mail->hasTo($this->rowan->user->email));
    });

    it('keeps a one-way hash of the email on a ban, and says the account is closed', function () {
        $restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms('ban'));

        expect($restriction->isBan())->toBeTrue()->and($restriction->ends_at)->toBeNull()
            ->and($restriction->email_hash)->toBe(hash('sha256', 'rowan@example.test'))
            ->and(AccountAction::query()->sole()->action)->toBe('ban');
        Mail::assertQueued(ActivityMail::class, fn (ActivityMail $mail) => $mail->alert->line === 'Your account has been closed.');
    });

    it('emails whatever the member chose, and never offers the choice', function () {
        $profileId = (string) $this->rowan->getKey();
        $preferences = app(ChannelPreferences::class);
        foreach (Kind::tunable() as $kind) {
            foreach ($kind->channels() as $channel) {
                $preferences->set($profileId, $kind, $channel, false);
            }
        }

        $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());

        Mail::assertQueued(ActivityMail::class, 1);
        expect(Kind::tunable())->not->toContain(Kind::Account)
            ->and(Kind::Account->channels())->toBe([Channel::Email])
            ->and(Kind::Account->label())->not->toBe('')->and(Kind::Account->hint())->not->toBe('')->and(Kind::Account->pushBody())->not->toBe('')
            ->and(array_keys($preferences->all($profileId)))->not->toContain('account');
        Livewire::actingAs($this->ash->user)->test(NotificationSettings::class)->assertDontSee('Account notices');
    });

    it('renders the account email with the moderator’s words and no settings footer', function () {
        $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());
        Mail::assertQueued(ActivityMail::class, function (ActivityMail $mail) {
            $html = $mail->render();

            return str_contains($html, 'You were unkind to people in a group.')
                && str_contains($html, 'Read more, or reply to us')
                && str_contains($html, 'whatever your notification settings say')
                && ! str_contains($html, 'No rush');
        });
    });

    it('still emails ordinary kinds as before', function () {
        $html = (new ActivityMail(new Alert(Kind::Reactions, 'Someone reacted to your post.', 'https://bu.test')))->render();

        expect($html)->toContain('No rush')->toContain('notification settings');
    });
});

describe('lifting and ending', function () {
    it('lifts, brings everything back, tells them and closes a waiting appeal', function () {
        $restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());
        $appeal = app(Appeals::class)->submit($restriction, 'I am sorry.');
        Mail::fake();

        $this->accounts->lift($this->keeper->user, $restriction);

        expect($restriction->fresh()->ended_how)->toBe('lifted')->and($restriction->fresh()->ended_by_user_id)->toBe($this->keeper->user_id)
            ->and($this->rowan->fresh()->lifecycle_state)->toBe('active')
            ->and($appeal->fresh()->state)->toBe('lifted')
            ->and(AccountAction::query()->latest('id')->first()->action)->toBe('lift');
        Mail::assertQueued(ActivityMail::class, fn (ActivityMail $mail) => $mail->alert->line === 'Your account is open again.' && $mail->alert->detail === null);
        acctRefused(fn () => $this->accounts->lift($this->keeper->user, $restriction), 409);
    });

    it('ends a suspension by itself on its day, from the scheduler, and no sooner', function () {
        $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms('suspension', now()->addDays(2)->toDateString()));
        $this->accounts->restrict($this->keeper->user, $this->ash, acctTerms('ban'));
        Mail::fake();

        $this->artisan('bu:end-suspensions')->expectsOutputToContain('No suspensions have ended.')->assertSuccessful();
        expect($this->rowan->fresh()->lifecycle_state)->toBe('suspended');

        $this->travel(3)->days();
        $this->artisan('bu:end-suspensions')->expectsOutputToContain('Ended 1 suspension.')->assertSuccessful();

        $ended = Restriction::query()->where('user_id', $this->rowan->user_id)->sole();
        expect($ended->ended_how)->toBe('expired')->and($ended->ended_by_user_id)->toBeNull()
            ->and($this->rowan->fresh()->lifecycle_state)->toBe('active')
            ->and($this->ash->fresh()->lifecycle_state)->toBe('suspended')
            ->and(AccountAction::query()->where('action', 'expire')->sole()->actor_user_id)->toBeNull();
        Mail::assertQueued(ActivityMail::class, fn (ActivityMail $mail) => str_contains($mail->alert->line, 'Your pause has ended'));
    });

    it('schedules both commands', function () {
        $commands = collect(app(Schedule::class)->events())->map(fn ($event) => (string) $event->command);

        expect($commands->contains(fn (string $c) => str_contains($c, 'bu:end-suspensions')))->toBeTrue()
            ->and($commands->contains(fn (string $c) => str_contains($c, 'bu:prune-restrictions')))->toBeTrue();
    });

    it('forgets old suspensions with their appeals, and never a ban', function () {
        $old = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());
        app(Appeals::class)->submit($old, 'Please look again.');
        $this->accounts->lift($this->keeper->user, $old);
        $ban = $this->accounts->restrict($this->keeper->user, $this->ash, acctTerms('ban'));
        $this->accounts->lift($this->keeper->user, $ban);

        $this->artisan('bu:prune-restrictions')->expectsOutputToContain('No old suspension records.')->assertSuccessful();

        $this->travel(13)->months();
        $this->artisan('bu:prune-restrictions')->expectsOutputToContain('Deleted 1 old suspension record.')->assertSuccessful();

        expect(Restriction::query()->pluck('kind')->all())->toBe(['ban'])
            ->and(Appeal::query()->count())->toBe(0)
            ->and(AccountAction::query()->where('restriction_id', $old->id)->count())->toBe(0);
    });
});

describe('a restricted member', function () {
    beforeEach(function () {
        $this->restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms('suspension', '2030-12-14'));
    });

    it('is sent to the status page instead of the app, signed out', function () {
        $this->actingAs($this->rowan->user)->get(route('bu.home'))->assertRedirect(route('bu.account.status'));

        $this->assertGuest('web');
        $this->get(route('bu.account.status'))->assertOk()
            ->assertSee('Your account is paused')->assertSee('You were unkind to people in a group.')->assertSee('December 14, 2030')
            ->assertSee('Rowan')->assertDontSee('Harassed two members')
            ->assertSee('mailto:contact@beusocial.com', false)->assertSee('only an appeal sent here counts');
    });

    it('cannot get into the admin panels or the dashboard either', function () {
        $this->actingAs($this->rowan->user)->get('/dashboard')->assertRedirect(route('bu.account.status'));
    });

    it('cannot get into the member panel either', function () {
        $this->actingAs($this->rowan->user)->get('/app')->assertRedirect(route('bu.account.status'));
    });

    it('can open the status page from the signed link in the email', function () {
        $this->get(route('bu.account.status.open', ['user' => $this->rowan->user_id]))->assertForbidden();

        $link = URL::temporarySignedRoute('bu.account.status.open', now()->addDay(), ['user' => $this->rowan->user_id]);
        $this->get($link)->assertRedirect(route('bu.account.status'));
        $this->get(route('bu.account.status'))->assertOk()->assertSee('Your account is paused');
    });

    it('sends anyone with nothing to show to sign in', function () {
        $this->get(route('bu.account.status'))->assertRedirect(route('login'));

        $this->accounts->lift($this->keeper->user, $this->restriction);
        $this->withSession([EnsureNotSuspended::SESSION_KEY => $this->rowan->user_id])
            ->get(route('bu.account.status'))->assertRedirect(route('login'))->assertSessionHas('status', 'Your account is open. You can sign in.');
    });

    it('says a ban does not end by itself', function () {
        $this->accounts->lift($this->keeper->user, $this->restriction);
        $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms('ban'));

        $this->withSession([EnsureNotSuspended::SESSION_KEY => $this->rowan->user_id])
            ->get(route('bu.account.status'))->assertOk()->assertSee('Your account is closed')->assertSee('does not end by itself');
    });

    it('sends a password reset link from the members list', function () {
        Notification::fake();
        $this->actingAs($this->keeper->user);

        Livewire::test(ListMembers::class)
            ->callTableAction('sendPasswordReset', $this->rowan)
            ->assertNotified(__('Password reset link sent'));

        Notification::assertSentTo($this->rowan->user, ResetPassword::class);
    });

    it('shows a suspension from before records were kept as lasting until it is lifted', function () {
        $this->restriction->update(['ends_at' => null]);

        $this->withSession([EnsureNotSuspended::SESSION_KEY => $this->rowan->user_id])
            ->get(route('bu.account.status'))->assertOk()->assertSee('until a moderator opens it again');
    });

    it('can appeal once at a time, in writing', function () {
        $status = fn () => acctRestrictedSession($this->rowan->user_id);

        $status()->call('appeal')->assertHasErrors(['message' => 'required'])
            ->set('message', str_repeat('x', Appeals::MAX_LENGTH + 1))->call('appeal')->assertHasErrors(['message' => 'max'])
            ->set('message', 'I was having a hard week and I am sorry.')->call('appeal')->assertHasNoErrors()
            ->assertSee('We have your appeal.')->assertSee('I was having a hard week');

        $appeal = Appeal::query()->sole();
        expect($appeal->state)->toBe('open')->and($appeal->user_id)->toBe($this->rowan->user_id)
            ->and(AccountAction::query()->where('action', 'appeal')->count())->toBe(1);

        expect(fn () => app(Appeals::class)->submit($this->restriction, 'Again'))->toThrow(AppealRefused::class);
        $status()->assertDontSee('Send appeal');
    });

    it('is told our decision stands, and may write again', function () {
        $appeal = app(Appeals::class)->submit($this->restriction, 'Please look again.');
        Mail::fake();
        app(Appeals::class)->decide($this->keeper->user, $appeal, 'upheld', 'Thank you for writing. We still need the pause to run.');

        Mail::assertQueued(ActivityMail::class, fn (ActivityMail $mail) => $mail->alert->line === 'We read your appeal.' && str_contains((string) $mail->alert->detail, 'We still need the pause'));
        expect($appeal->fresh()->state)->toBe('upheld')->and($this->restriction->fresh()->inForce())->toBeTrue()
            ->and(AccountAction::query()->where('action', 'uphold')->count())->toBe(1);

        acctRestrictedSession($this->rowan->user_id)
            ->assertSee('our decision stands')->assertSee('We still need the pause')->assertSee('Send appeal')
            ->set('message', 'One more thing.')->call('appeal')->assertHasNoErrors();
        expect(Appeal::query()->count())->toBe(2);
    });

    it('can delete their account from the status page, with their password', function () {
        $userId = $this->rowan->user_id;
        $status = acctRestrictedSession($userId);

        $status->set('password', 'not-it')->call('deleteAccount')->assertHasErrors('password');
        expect(User::query()->find($userId))->not->toBeNull();

        $status->set('password', 'a-good-password')->call('deleteAccount')->assertRedirect('/');
        expect(User::query()->find($userId))->toBeNull();
    });

    it('cannot act on the status page without a restriction in force', function () {
        $this->accounts->lift($this->keeper->user, $this->restriction);

        acctRestrictedSession($this->rowan->user_id)->assertRedirect(route('login'));
        acctRefused(fn () => app(Appeals::class)->submit($this->restriction, 'Hello'), 409);
    });
});

describe('answering appeals', function () {
    beforeEach(function () {
        $this->restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());
        $this->appeal = app(Appeals::class)->submit($this->restriction, 'Please look again.');
        Mail::fake();
    });

    it('lifts the restriction and sends the written reply in one email', function () {
        app(Appeals::class)->decide($this->keeper->user, $this->appeal, 'lifted', 'You are right, we got this wrong.');

        expect($this->appeal->fresh()->state)->toBe('lifted')->and($this->appeal->fresh()->reply)->toBe('You are right, we got this wrong.')
            ->and($this->appeal->fresh()->decided_by_user_id)->toBe($this->keeper->user_id)
            ->and($this->rowan->fresh()->lifecycle_state)->toBe('active');
        Mail::assertQueued(ActivityMail::class, 1);
        Mail::assertQueued(ActivityMail::class, fn (ActivityMail $mail) => str_contains((string) $mail->alert->detail, 'You are right, we got this wrong.'));
    });

    it('needs an administrator, an open appeal, a known outcome and a reply', function () {
        acctRefused(fn () => app(Appeals::class)->decide($this->ash->user, $this->appeal, 'lifted', 'Hi'), 403);
        acctRefused(fn () => app(Appeals::class)->decide($this->keeper->user, $this->appeal, 'maybe', 'Hi'), 422);
        acctRefused(fn () => app(Appeals::class)->decide($this->keeper->user, $this->appeal, 'lifted', '  '), 422);
        acctRefused(fn () => app(Appeals::class)->submit($this->restriction, str_repeat('x', 3000)), 422);

        app(Appeals::class)->decide($this->keeper->user, $this->appeal, 'upheld', 'Not this time.');
        acctRefused(fn () => app(Appeals::class)->decide($this->keeper->user, $this->appeal, 'lifted', 'Changed my mind'), 409);
    });
});

describe('what everyone else sees', function () {
    beforeEach(function () {
        $this->group = Community::query()->where('slug', 'small-wins')->firstOrFail();
        foreach ([$this->ash, $this->rowan] as $profile) {
            Membership::query()->create(['community_id' => $this->group->getKey(), 'profile_id' => $profile->getKey(), 'status' => 'active']);
        }
        $this->actingAs($this->ash->user);
        app(CreateRelationship::class)->follow($this->ash, $this->rowan);
        app(Friendships::class)->request($this->ash, $this->rowan);
        $this->actingAs($this->rowan->user);
        app(Friendships::class)->accept($this->rowan, $this->ash);

        Livewire::actingAs($this->rowan->user)->test(Composer::class)->set('body', 'A post from Rowan')->call('publish');
        $this->discussion = GroupDiscussion::query()->create(['community_id' => $this->group->getKey(), 'profile_id' => $this->rowan->getKey(), 'title' => 'Rowan thread', 'body' => 'Hello']);
        $this->messenger = app(Messenger::class);
        $this->messenger->startWith($this->rowan, $this->ash, 'Hi Ash');
    });

    $visible = function (): array {
        $ash = $this->ash->fresh();

        return [
            'post' => app(VisiblePosts::class)->anywhere($ash)->where('author_profile_id', $this->rowan->getKey())->exists(),
            'directory' => app(Directory::class)->findable($ash)->whereKey($this->rowan->getKey())->exists(),
            'discussion' => StarterGroupAccess::visibleAuthors(GroupDiscussion::query(), $ash)->whereKey($this->discussion->getKey())->exists(),
            'inbox' => app(Inbox::class)->for($ash)->isNotEmpty(),
        ];
    };

    it('hides their posts, profile, group talk and conversations, and brings them back', function () use ($visible) {
        expect($visible->call($this))->toBe(['post' => true, 'directory' => true, 'discussion' => true, 'inbox' => true]);

        $restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());
        expect($visible->call($this))->toBe(['post' => false, 'directory' => false, 'discussion' => false, 'inbox' => false]);
        Livewire::actingAs($this->ash->user)->test(MemberProfile::class, ['handle' => 'rowan'])->assertNotFound();
        expect(GroupDiscussion::query()->count())->toBe(1)->and(Publication::query()->where('author_profile_id', $this->rowan->getKey())->count())->toBe(1);

        $this->accounts->lift($this->keeper->user, $restriction);
        expect($visible->call($this))->toBe(['post' => true, 'directory' => true, 'discussion' => true, 'inbox' => true]);
    });

    it('keeps a restricted member from being messaged', function () {
        $conversation = app(Inbox::class)->for($this->ash)->first()->id;
        $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());

        expect(fn () => $this->messenger->send($this->ash->fresh(), $conversation, 'Are you there?'))->toThrow(MessagingRefused::class);
    });
})->skip(fn () => false);

describe('signing up again', function () {
    it('refuses a closed member’s email in any spelling, and lets it back in once lifted', function () {
        $restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms('ban'));
        $this->rowan->user->delete();

        $input = ['name' => 'Rowan Again', 'email' => ' ROWAN@example.TEST ', 'password' => 'A-strong-password-123!', 'password_confirmation' => 'A-strong-password-123!'];
        expect(fn () => app(CreateNewUser::class)->create($input))->toThrow(ValidationException::class)
            ->and(User::query()->where('email', 'rowan@example.test')->exists())->toBeFalse()
            ->and(app(BannedEmails::class)->blocks('rowan@example.test'))->toBeTrue()
            ->and(app(BannedEmails::class)->blocks('someone@example.test'))->toBeFalse();

        try {
            app(CreateNewUser::class)->create($input);
        } catch (ValidationException $exception) {
            expect($exception->errors()['email'][0])->toContain('Terms')->not->toContain('banned');
        }

        $restriction->update(['ended_at' => now(), 'ended_how' => 'lifted']);
        expect(app(CreateNewUser::class)->create($input)->email)->toBe('rowan@example.test');
    });

    it('does not block the email of a member who was only suspended', function () {
        $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());

        expect(app(BannedEmails::class)->blocks('rowan@example.test'))->toBeFalse();
    });
});

describe('from the reports queue and the profile', function () {
    beforeEach(function () {
        $this->actingAs($this->ash->user);
        $this->report = app(Reports::class)->report($this->ash, 'profile', (string) $this->rowan->getKey(), 'spam');
    });

    it('settles the report when an administrator pauses the account, with the reasons', function () {
        Livewire::actingAs($this->keeper->user)->test(RestrictMember::class, ['profileId' => (string) $this->rowan->getKey(), 'reportId' => $this->report->id])
            ->set('endsOn', now()->addDays(3)->toDateString())->set('memberReason', 'Selling things in groups.')->set('privateReason', 'Three reports.')
            ->call('restrict')->assertHasNoErrors()->assertDispatched('bu-member-restricted');

        expect($this->report->fresh()->state)->toBe('resolved')
            ->and(Restriction::query()->sole()->reason_member)->toBe('Selling things in groups.')
            ->and(ReportAction::query()->sole()->action)->toBe('suspend')
            ->and(ReportAction::query()->sole()->note)->toBe('Three reports.');

        Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)->dispatch('bu-member-restricted')->set('show', 'closed')->assertSee('Account paused');
    });

    it('needs both reasons', function () {
        Livewire::actingAs($this->keeper->user)->test(RestrictMember::class, ['profileId' => (string) $this->rowan->getKey(), 'reportId' => $this->report->id])
            ->call('restrict')->assertHasErrors(['memberReason', 'privateReason']);
    });

    it('can close the account from a report', function () {
        Livewire::actingAs($this->keeper->user)->test(RestrictMember::class, ['profileId' => (string) $this->rowan->getKey(), 'reportId' => $this->report->id])
            ->set('kind', 'ban')->set('memberReason', 'Scams.')->set('privateReason', 'Confirmed.')->call('restrict')->assertHasNoErrors();

        expect(Restriction::query()->sole()->isBan())->toBeTrue()->and(ReportAction::query()->sole()->action)->toBe('ban');
        Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)->set('show', 'closed')->assertSee('Account closed');
    });

    it('refuses mismatched or missing terms and group moderators', function () {
        $moderation = app(Moderation::class);

        acctRefused(fn () => $moderation->decide($this->keeper->user, $this->report, 'ban', null, null, acctTerms('suspension')), 422);
        acctRefused(fn () => $moderation->decide($this->keeper->user, $this->report, 'suspend', null, null, null), 422);
        acctRefused(fn () => $moderation->decideInGroup($this->keeper->user, Report::query()->whereKey($this->report->id)->first(), 'ban'), 422);
        expect(Restriction::query()->count())->toBe(0);
    });

    it('is closed to members who are not administrators', function () {
        acctRefused(fn () => Livewire::actingAs($this->ash->user)->test(RestrictMember::class, ['profileId' => (string) $this->rowan->getKey()]), 403);
    });

    it('is offered on the profile menu to administrators only, and never for administrators', function () {
        Livewire::actingAs($this->keeper->user)->test(MemberProfile::class, ['handle' => 'rowan'])
            ->assertSee('Pause or close account')->assertSet('restricting', false)
            ->dispatch('bu-restrict-open')->assertSet('restricting', true)->assertSee('Only administrators can do this')
            ->dispatch('bu-member-restricted')->assertRedirect(route('bu.people'));

        Livewire::actingAs($this->ash->user)->test(MemberProfile::class, ['handle' => 'rowan'])->assertDontSee('Pause or close account');
        acctRefused(fn () => Livewire::actingAs($this->ash->user)->test(MemberProfile::class, ['handle' => 'rowan'])->dispatch('bu-restrict-open'), 403);
        Livewire::actingAs($this->ash->user)->test(MemberProfile::class, ['handle' => 'keeper'])->assertDontSee('Pause or close account');
        Livewire::actingAs($this->keeper->user)->test(MemberProfile::class, ['handle' => 'keeper'])->assertDontSee('Pause or close account');
    });

    it('acts straight from the profile with no report', function () {
        Livewire::actingAs($this->keeper->user)->test(RestrictMember::class, ['profileId' => (string) $this->rowan->getKey()])
            ->set('memberReason', 'Please take a break.')->set('privateReason', 'Heated.')->call('restrict')->assertHasNoErrors();

        expect(Restriction::query()->sole()->profile_id)->toBe((string) $this->rowan->getKey())->and($this->report->fresh()->state)->toBe('open');
    });
});

describe('in the admin panel', function () {
    beforeEach(function () {
        $this->actingAs($this->keeper->user);
        Filament::setCurrentPanel('admin');
        Filament::setTenant(Team::factory()->create(['user_id' => $this->keeper->user_id]));
    });

    it('is closed to non-admins', function () {
        $this->actingAs($this->ash->user);

        expect(MemberResource::canAccess())->toBeFalse()->and(AppealResource::canAccess())->toBeFalse()->and(AccountActionResource::canAccess())->toBeFalse();
    });

    it('pauses, shows the status, and lifts from the members list', function () {
        $this->actingAs($this->keeper->user);
        expect(MemberResource::canAccess())->toBeTrue()->and(MemberResource::canCreate())->toBeFalse();

        Livewire::test(ListMembers::class)
            ->assertCanSeeTableRecords([$this->ash, $this->rowan])
            ->assertTableActionHidden('restrict', $this->keeper)
            ->assertTableActionHidden('lift', $this->rowan)
            ->callTableAction('restrict', $this->rowan, ['kind' => 'suspension', 'endsOn' => '2030-12-14', 'memberReason' => 'Please take a break.', 'privateReason' => 'Heated.'])
            ->assertHasNoTableActionErrors()
            ->assertSee('Paused until December 14, 2030')
            ->assertTableActionHidden('restrict', $this->rowan)
            ->callTableAction('lift', $this->rowan)
            ->assertSee('Active');

        expect(Restriction::query()->sole()->ended_how)->toBe('lifted');

        Livewire::test(ListMembers::class)
            ->callTableAction('restrict', $this->ash, ['kind' => 'ban', 'memberReason' => 'Scams.', 'privateReason' => 'Confirmed.'])
            ->assertSee('Closed');
    });

    it('shows a suspension from before records were kept, and cannot lift one it has no record of', function () {
        $this->actingAs($this->keeper->user);
        $this->rowan->update(['lifecycle_state' => 'suspended']);

        Livewire::test(ListMembers::class)->assertSee('Paused');
        acctRefused(fn () => Livewire::test(ListMembers::class)->callTableAction('lift', $this->rowan), 404);
    });

    it('will not answer an appeal without a reply', function () {
        $restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());
        $appeal = app(Appeals::class)->submit($restriction, 'Please look again.');
        $this->actingAs($this->keeper->user);

        Livewire::test(ListAppeals::class)->callTableAction('uphold', $appeal, ['reply' => ''])->assertHasTableActionErrors(['reply' => 'required']);
    });

    it('answers appeals with a written reply, and lists the log', function () {
        $restriction = $this->accounts->restrict($this->keeper->user, $this->rowan, acctTerms());
        $appeal = app(Appeals::class)->submit($restriction, 'Please look again.');
        $second = $this->accounts->restrict($this->keeper->user, $this->ash, acctTerms('ban'));
        $other = app(Appeals::class)->submit($second, 'I did nothing.');
        $this->actingAs($this->keeper->user);
        expect(AppealResource::canAccess())->toBeTrue()->and(AppealResource::canCreate())->toBeFalse();

        Livewire::test(ListAppeals::class)
            ->assertCanSeeTableRecords([$appeal, $other])
            ->callTableAction('uphold', $other, ['reply' => 'Not this time.'])->assertHasNoTableActionErrors()
            ->assertCanNotSeeTableRecords([$other])
            ->callTableAction('lift', $appeal, ['reply' => 'Welcome back.'])->assertHasNoTableActionErrors()
            ->filterTable('state', 'lifted')->assertCanSeeTableRecords([$appeal])->assertTableActionHidden('lift', $appeal);

        expect($this->rowan->fresh()->lifecycle_state)->toBe('active')->and($this->ash->fresh()->lifecycle_state)->toBe('suspended');

        expect(AccountActionResource::canAccess())->toBeTrue()->and(AccountActionResource::canCreate())->toBeFalse();
        Livewire::test(ListAccountActions::class)->assertCanSeeTableRecords(AccountAction::query()->get())->assertSee('Keeper');
    });
});

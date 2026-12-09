<?php

use App\Models\GroupDiscussion;
use App\Models\User;
use bu\Social\Digest\DigestBuilder;
use bu\Social\Digest\DigestMail;
use bu\Social\Digest\DigestNotConfigured;
use bu\Social\Digest\DigestPreferences;
use bu\Social\Digest\DigestSender;
use bu\Social\Digest\DigestSettings;
use bu\Social\Digest\Frequency;
use bu\Social\Digest\SendDigest;
use bu\Social\Filament\Digest\ManageDigest;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\EditProfile;
use bu\Social\Privacy\Closeness;
use bu\Social\Privacy\Level;
use bu\Social\Safety\Mutes;
use Carbon\CarbonImmutable;
use Database\Seeders\StarterGroupsSeeder;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Liberu\Foundation\Organizations\Models\Team;
use Liberu\Foundation\RolesPermissions\Models\Role;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\Mailer\Bridge\Postmark\Transport\PostmarkApiTransport;

/** A Monday that is the first Monday of January 2030, at 14:00 in London. */
const DG_FIRST_MONDAY = '2030-01-07 14:00:00';

function dgProfile(User $user): Profile
{
    test()->actingAs($user);

    return app(GetProfile::class)->forUser($user->getKey());
}

function dgMember(string $name, array $attributes = []): Profile
{
    return dgProfile(User::factory()->create(['name' => $name, 'onboarding_completed_at' => now()->subYear(), ...$attributes]));
}

function dgFriends(Profile $a, Profile $b): void
{
    Relationship::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $a->getKey(), 'target_profile_id' => $b->getKey(), 'relationship_type' => 'friend', 'status' => 'accepted']);
    app(Closeness::class)->flush();
}

function dgCircle(Profile $owner, Profile $member): void
{
    DB::table('BU_circle_members')->insert(['owner_profile_id' => $owner->getKey(), 'member_profile_id' => $member->getKey(), 'created_at' => now(), 'updated_at' => now()]);
    app(Closeness::class)->flush();
}

function dgBlock(Profile $blocker, Profile $blocked): void
{
    DB::table('social_profile_blocks')->insert(['blocker_profile_id' => $blocker->getKey(), 'blocked_profile_id' => $blocked->getKey(), 'created_at' => now(), 'updated_at' => now()]);
    app(Closeness::class)->flush();
}

function dgPost(Profile $author, string $body, Level $level): Publication
{
    Livewire::actingAs($author->user)->test(Composer::class)->set('body', $body)->set('audience', $level->value)->call('publish')->assertHasNoErrors();

    return Publication::query()->where('body', $body)->sole();
}

function dgGroup(string $slug): Community
{
    return Community::query()->where('slug', $slug)->firstOrFail();
}

function dgJoin(Profile $profile, Community $group): void
{
    Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $profile->getKey(), 'status' => 'active']);
}

function dgDiscuss(Profile $author, Community $group, string $title): void
{
    GroupDiscussion::query()->create(['community_id' => $group->getKey(), 'profile_id' => $author->getKey(), 'title' => $title, 'body' => 'Hello']);
}

/** What an admin saves on the settings page, as the next request reads it. */
function dgSettings(array $values): void
{
    $settings = app(DigestSettings::class);

    foreach ($values as $key => $value) {
        $settings->{$key} = $value;
    }

    $settings->save();
    app()->forgetInstance(DigestSettings::class);
    app()->forgetInstance(DigestBuilder::class);
    app()->forgetInstance(DigestSender::class);
}

function dgConfigured(array $values = []): void
{
    dgSettings(['enabled' => true, 'postmark_token' => 'server-token-1234', 'from_address' => 'hello@example.test', 'from_name' => 'The Team', 'message_stream' => 'broadcast', ...$values]);
}

function dgSuperAdmin(): User
{
    $user = User::factory()->create(['onboarding_completed_at' => now()]);
    $team = Team::factory()->create(['user_id' => $user->id]);
    $user->forceFill(['current_team_id' => $team->id])->save();
    setPermissionsTeamId($team->id);
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'team_id' => $team->id]);
    $user->assignRole('super_admin');
    app(PermissionRegistrar::class)->setPermissionsTeamId(null);

    return $user->fresh();
}

/** The digest this recipient would get, as one flat list of everything it says. */
function dgSays(Profile $recipient): array
{
    $digest = app(DigestBuilder::class)->for($recipient, now()->toImmutable());

    return [
        'posts' => array_column($digest->posts ?? [], 'excerpt'),
        'members' => $digest->newMembers ?? [],
        'groups' => $digest->groups ?? [],
    ];
}

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse(DG_FIRST_MONDAY, 'UTC'));
    dgConfigured();

    $this->robin = dgMember('Robin Ash');
    $this->fern = dgMember('Fern Friend');
    $this->cedar = dgMember('Cedar Circle');
    $this->moss = dgMember('Moss Further');
    $this->slate = dgMember('Slate Stranger');

    // Fern is Robin's friend and Moss is Fern's. Cedar is in Robin's Circle only.
    dgFriends($this->robin, $this->fern);
    dgFriends($this->fern, $this->moss);
    dgCircle($this->robin, $this->cedar);
});

describe('what it says, under the four privacy levels', function () {
    it('shows posts from the Circle and friends that Robin could already see, and nothing else', function () {
        dgPost($this->fern, 'Fern to friends', Level::Friends);
        dgPost($this->fern, 'Fern to friends of friends', Level::FriendsOfFriends);
        dgPost($this->fern, 'Fern to everyone', Level::Everyone);
        dgPost($this->fern, 'Fern to herself', Level::OnlyMe);
        dgPost($this->cedar, 'Cedar to everyone', Level::Everyone);
        // Cedar is in Robin's Circle, but not the other way round, so Cedar's Friends post is not Robin's to see.
        dgPost($this->cedar, 'Cedar to her friends', Level::Friends);
        dgPost($this->moss, 'Moss to everyone', Level::Everyone);
        dgPost($this->slate, 'Slate to friends', Level::Friends);
        dgPost($this->slate, 'Slate to everyone', Level::Everyone);
        dgPost($this->robin, 'Robin to everyone', Level::Everyone);

        expect(dgSays($this->robin)['posts'])->toEqualCanonicalizing([
            'Fern to friends', 'Fern to friends of friends', 'Fern to everyone', 'Cedar to everyone',
        ]);
    });

    it('shows a Circle post only to the person who was put in that Circle', function () {
        dgCircle($this->cedar, $this->robin);
        dgPost($this->cedar, 'Cedar to her Circle', Level::Circle);
        dgPost($this->fern, 'Fern to her Circle', Level::Circle);

        expect(dgSays($this->robin)['posts'])->toBe(['Cedar to her Circle']);
    });

    it('leaves out blocked and muted people, and nobody posting outside the period', function () {
        $blocked = dgMember('Blocked Birch');
        $muted = dgMember('Muted Moss');
        foreach ([$blocked, $muted] as $friend) {
            dgFriends($this->robin, $friend);
        }
        dgPost($blocked, 'From a blocked friend', Level::Everyone);
        dgPost($muted, 'From a muted friend', Level::Everyone);
        dgPost($this->fern, 'From Fern, kept', Level::Everyone);
        $old = dgPost($this->fern, 'From Fern, long ago', Level::Everyone);
        $old->forceFill(['published_at' => now()->subMonths(2)])->save();

        dgBlock($this->robin, $blocked);
        app(Mutes::class)->muteProfile($this->robin, $muted);

        expect(dgSays($this->robin)['posts'])->toBe(['From Fern, kept']);
    });

    it('lists new members who joined in the period, except blocked, muted and search-hidden ones', function () {
        $recent = fn (string $name) => dgMember($name, ['onboarding_completed_at' => now()->subDays(3)]);
        $kept = $recent('Kept Katsura');
        $blocked = $recent('Blocked Birch');
        $muted = $recent('Muted Moss');
        dgMember('Old Hand', ['onboarding_completed_at' => now()->subMonths(3)]);
        dgBlock($blocked, $this->robin);
        app(Mutes::class)->muteProfile($this->robin, $muted);

        expect(dgSays($this->robin)['members'])->toBe(['Kept Katsura'])->and($kept->exists)->toBeTrue();
    });

    it('lists groups Robin belongs to where people they can see have been talking', function () {
        $this->seed(StarterGroupsSeeder::class);
        $porch = dgGroup('the-front-porch');
        $wins = dgGroup('small-wins');
        $table = dgGroup('the-making-table');
        $quiet = dgGroup('work-in-progress');
        foreach ([$porch, $wins, $quiet] as $group) {
            dgJoin($this->robin, $group);
        }
        dgDiscuss($this->fern, $porch, 'Hello');
        dgDiscuss($this->fern, $table, 'Somewhere Robin is not');
        dgDiscuss($this->slate, $wins, 'From someone Robin blocked');
        dgBlock($this->robin, $this->slate);

        expect(dgSays($this->robin)['groups'])->toBe(['The Front Porch']);

        app(Mutes::class)->muteGroup($this->robin, (string) $porch->getKey());
        expect(dgSays($this->robin)['groups'])->toBe([]);
    });

    it('is empty, so skipped, when there is nothing to say', function () {
        expect(app(DigestBuilder::class)->for($this->robin, now()->toImmutable())->isEmpty())->toBeTrue();

        Mail::fake();
        expect(app(DigestSender::class)->send($this->robin, now()->toImmutable()))->toBeFalse();
        Mail::assertNothingSent();
    });

    it('follows the sections an admin switched off', function () {
        dgPost($this->fern, 'Fern to everyone', Level::Everyone);
        dgSettings(['show_posts' => false, 'show_new_members' => false]);
        $digest = app(DigestBuilder::class)->for($this->robin, now()->toImmutable());

        expect($digest->posts)->toBeNull()->and($digest->newMembers)->toBeNull()->and($digest->groups)->toBe([])
            ->and($digest->isEmpty())->toBeTrue();
    });
});

describe('the email', function () {
    beforeEach(function () {
        config(['bu.brand.name' => 'Test Brand']);
        dgPost($this->fern, 'A *kind* [link](https://evil.test) post', Level::Everyone);
    });

    it('goes out through the digest mailer with the one-click unsubscribe headers', function () {
        Mail::fake();

        expect(app(DigestSender::class)->send($this->robin, now()->toImmutable()))->toBeTrue();

        Mail::assertSent(DigestMail::class, function (DigestMail $mail) {
            $unsubscribe = URL::signedRoute('bu.digest.unsubscribe', ['profile' => $this->robin->getKey()]);

            return $mail->hasTo($this->robin->user->email)
                && $mail->hasFrom('hello@example.test', 'The Team')
                && $mail->headers()->text['List-Unsubscribe'] === '<'.$unsubscribe.'>'
                && $mail->headers()->text['List-Unsubscribe-Post'] === 'List-Unsubscribe=One-Click';
        });
    });

    it('is built on Postmark with the saved token and message stream, apart from the default mailer', function () {
        Mail::fake();
        app(DigestSender::class)->send($this->robin, now()->toImmutable());

        expect(config('mail.mailers.'.app(DigestSender::class)->mailerName()))->toBe(['transport' => 'postmark', 'token' => 'server-token-1234', 'message_stream_id' => 'broadcast'])
            ->and((new MailManager(app()))->mailer(app(DigestSender::class)->mailerName())->getSymfonyTransport())->toBeInstanceOf(PostmarkApiTransport::class)
            ->and(config('mail.default'))->not->toBe('digest')->and(config('mail.mailers.postmark'))->not->toHaveKey('token');
    });

    it('uses a changed token on the next send', function () {
        Mail::fake();
        app(DigestSender::class)->send($this->robin, now()->toImmutable());
        dgConfigured(['postmark_token' => 'a-newer-token']);
        app(DigestSender::class)->send($this->robin, now()->toImmutable());

        expect(config('mail.mailers.'.app(DigestSender::class)->mailerName().'.token'))->toBe('a-newer-token');
    });

    it('refuses to send, and sends nothing, until Postmark is fully set up', function (string $missing) {
        Mail::fake();
        dgSettings([$missing => $missing === 'message_stream' ? '' : null]);

        expect(fn () => app(DigestSender::class)->send($this->robin, now()->toImmutable()))
            ->toThrow(DigestNotConfigured::class, 'Digest settings');
        Mail::assertNothingSent();
    })->with(['postmark_token', 'from_address', 'message_stream']);

    it('names the brand from config, the period from the frequency, and says no counts', function (string $frequency, string $word) {
        dgSettings(['frequency' => $frequency]);
        $mail = new DigestMail($this->robin, app(DigestBuilder::class)->for($this->robin, now()->toImmutable()), app(DigestSettings::class));
        $html = $mail->render();

        expect($mail->envelope()->subject)->toBe("A gentle look back at your {$word} on Test Brand")
            ->and($html)->toContain('Hi Robin,')->toContain('Test Brand')->toContain("once a {$word}")
            ->toContain('From people close to you')->toContain('Fern Friend')
            ->toContain(route('bu.home'))->toContain('unsubscribe here')
            ->not->toContain('BeU Social')->not->toContain('—')
            // A member's own words are text, never links or formatting of ours.
            ->not->toContain('href="https://evil.test"')
            ->and(strpos($html, 'From people close to you'))->toBeLessThan(strpos($html, 'New faces'))
            ->and(strpos($html, 'New faces'))->toBeLessThan(strpos($html, 'In your groups'));
    })->with([['monthly', 'month'], ['weekly', 'week']]);

    it('shows a gentle line for a section with nothing in it, and drops a switched-off section', function () {
        dgSettings(['show_groups' => false]);
        $html = (new DigestMail($this->robin, app(DigestBuilder::class)->for($this->robin, now()->toImmutable()), app(DigestSettings::class)))->render();

        expect($html)->toContain('No one new joined this month.')->not->toContain('In your groups');
    });

    it('keeps the wording in the lang file free of em dashes', function () {
        expect(file_get_contents(base_path('packages/bu-social/resources/lang/en/digest.php')))->not->toContain('—');
    });
});

describe('opting out', function () {
    it('is on by default, and the switch in Edit profile turns it off and on, saved at once', function () {
        expect(app(DigestPreferences::class)->wants((string) $this->robin->getKey()))->toBeTrue();

        Livewire::actingAs($this->robin->user)->test(EditProfile::class)
            ->assertSet('digest', true)->assertSee('Email me a digest')->assertSee('Sent once a month')
            ->set('digest', false);
        expect(app(DigestPreferences::class)->wants((string) $this->robin->getKey()))->toBeFalse();

        Livewire::actingAs($this->robin->user)->test(EditProfile::class)->assertSet('digest', false)->set('digest', true);
        expect(app(DigestPreferences::class)->wants((string) $this->robin->getKey()))->toBeTrue();
    });

    it('shows the frequency an admin chose, read only', function () {
        dgSettings(['frequency' => 'weekly']);

        Livewire::actingAs($this->robin->user)->test(EditProfile::class)->assertSee('Sent once a week');
    });

    it('is done by the signed link, without signing in, by GET or by the mail app’s one-click POST', function (string $method) {
        $url = URL::signedRoute('bu.digest.unsubscribe', ['profile' => $this->robin->getKey()]);

        $this->call($method, $url)->assertOk()->assertSee('You are unsubscribed');

        expect(app(DigestPreferences::class)->wants((string) $this->robin->getKey()))->toBeFalse()
            ->and(app(DigestPreferences::class)->wants((string) $this->fern->getKey()))->toBeTrue();
    })->with(['GET', 'POST']);

    it('refuses a link that is not signed for that member', function () {
        $url = URL::signedRoute('bu.digest.unsubscribe', ['profile' => $this->robin->getKey()]);

        $this->get(route('bu.digest.unsubscribe', ['profile' => $this->robin->getKey()]))->assertForbidden();
        $this->get(str_replace($this->robin->getKey(), $this->fern->getKey(), $url))->assertForbidden();

        expect(app(DigestPreferences::class)->wants((string) $this->robin->getKey()))->toBeTrue()
            ->and(app(DigestPreferences::class)->wants((string) $this->fern->getKey()))->toBeTrue();
    });

    it('queues nothing for someone who opted out', function () {
        Bus::fake();
        config(['app.timezone' => 'UTC']);
        $this->travelTo(CarbonImmutable::parse('2030-01-07 09:00:00', 'UTC'));
        app(DigestPreferences::class)->set((string) $this->robin->getKey(), false);
        dgPost($this->fern, 'Fern to everyone', Level::Everyone);

        $this->artisan('bu:send-digests')->assertSuccessful();

        Bus::assertNotDispatched(SendDigest::class, fn (SendDigest $job) => $job->recipient->is($this->robin));
        Bus::assertDispatched(SendDigest::class, fn (SendDigest $job) => $job->recipient->is($this->fern));
    });
});

describe('when it goes out', function () {
    beforeEach(fn () => Bus::fake());

    /** Who got a job, by name. */
    $queued = fn () => Bus::dispatched(SendDigest::class)->map(fn (SendDigest $job) => $job->recipient->user->name)->sort()->values()->all();

    it('is 9 AM on the first Monday in each member’s own timezone', function () use ($queued) {
        // 14:00 UTC on 7 January: 09:00 in New York, 14:00 in London, 23:00 in Tokyo.
        $this->robin->user->forceFill(['timezone' => 'America/New_York'])->save();
        $this->fern->user->forceFill(['timezone' => 'Europe/London'])->save();
        $this->cedar->user->forceFill(['timezone' => 'Asia/Tokyo'])->save();

        $this->artisan('bu:send-digests');

        expect($queued())->toBe(['Robin Ash']);

        // 00:00 UTC: 09:00 in Tokyo.
        Bus::fake();
        $this->travelTo(CarbonImmutable::parse('2030-01-07 00:00:00', 'UTC'));
        $this->artisan('bu:send-digests');

        expect($queued())->toBe(['Cedar Circle']);
    });

    it('uses the app timezone for a member who has not set one', function () use ($queued) {
        config(['app.timezone' => 'UTC']);
        $this->travelTo(CarbonImmutable::parse('2030-01-07 09:00:00', 'UTC'));

        $this->artisan('bu:send-digests');

        expect($queued())->toContain('Robin Ash', 'Slate Stranger');
    });

    it('sends monthly only on the first Monday, never a later one or another weekday', function (string $moment) use ($queued) {
        $this->robin->user->forceFill(['timezone' => 'UTC'])->save();
        $this->travelTo(CarbonImmutable::parse($moment, 'UTC'));

        $this->artisan('bu:send-digests');

        expect($queued())->not->toContain('Robin Ash');
    })->with([
        'the second Monday' => '2030-01-14 09:00:00',
        'the first Tuesday' => '2030-01-08 09:00:00',
        'the first Monday, an hour early' => '2030-01-07 08:00:00',
        'the first Monday, an hour late' => '2030-01-07 10:00:00',
        'the last day of the first week' => '2030-02-04 10:00:00',
    ]);

    it('sends weekly on every Monday', function (string $moment) use ($queued) {
        dgSettings(['frequency' => 'weekly']);
        $this->robin->user->forceFill(['timezone' => 'UTC'])->save();
        $this->travelTo(CarbonImmutable::parse($moment, 'UTC'));

        $this->artisan('bu:send-digests');

        expect($queued())->toContain('Robin Ash');
    })->with(['the first Monday' => '2030-01-07 09:00:00', 'the second' => '2030-01-14 09:00:00', 'the fifth' => '2030-01-28 09:00:00']);

    it('never sends twice in one month, however often it runs', function () {
        $this->robin->user->forceFill(['timezone' => 'UTC'])->save();
        $this->travelTo(CarbonImmutable::parse('2030-01-07 09:00:00', 'UTC'));

        $this->artisan('bu:send-digests');
        $this->artisan('bu:send-digests');
        $this->travelTo(CarbonImmutable::parse('2030-01-07 09:59:00', 'UTC'));
        $this->artisan('bu:send-digests');

        expect(Bus::dispatched(SendDigest::class)->filter(fn (SendDigest $job) => $job->recipient->is($this->robin)))->toHaveCount(1);

        // And the next month is a new period.
        $this->travelTo(CarbonImmutable::parse('2030-02-04 09:00:00', 'UTC'));
        $this->artisan('bu:send-digests');

        expect(Bus::dispatched(SendDigest::class)->filter(fn (SendDigest $job) => $job->recipient->is($this->robin)))->toHaveCount(2);
    });

    it('never sends twice in one ISO week, and sends again the next', function () {
        dgSettings(['frequency' => 'weekly']);
        $this->robin->user->forceFill(['timezone' => 'UTC'])->save();
        $mine = fn () => Bus::dispatched(SendDigest::class)->filter(fn (SendDigest $job) => $job->recipient->is($this->robin))->count();

        $this->travelTo(CarbonImmutable::parse('2030-01-07 09:00:00', 'UTC'));
        $this->artisan('bu:send-digests');
        $this->artisan('bu:send-digests');
        expect($mine())->toBe(1);

        $this->travelTo(CarbonImmutable::parse('2030-01-14 09:00:00', 'UTC'));
        $this->artisan('bu:send-digests');
        expect($mine())->toBe(2);
    });

    it('claims a period only once, even for two runs at the same moment', function () {
        $preferences = app(DigestPreferences::class);
        $id = (string) $this->robin->getKey();

        expect($preferences->claim($id, '2030-01'))->toBeTrue()->and($preferences->claim($id, '2030-01'))->toBeFalse()
            ->and($preferences->claim($id, '2030-02'))->toBeTrue();
    });

    it('does nothing at all while the admin switch is off, which is how it starts', function () {
        dgSettings(['enabled' => false]);
        $this->travelTo(CarbonImmutable::parse('2030-01-07 09:00:00', 'UTC'));

        $this->artisan('bu:send-digests')->assertSuccessful();

        Bus::assertNotDispatched(SendDigest::class);
        expect(DB::table('BU_member_preferences')->whereNotNull('digest_sent_for')->exists())->toBeFalse();
    });

    it('starts switched off, monthly, on Postmark’s broadcast stream, with no token', function () {
        DB::table('settings')->where('group', 'BU_digest')->delete();
        app()->forgetInstance(DigestSettings::class);
        (require base_path('packages/bu-social/database/settings/2026_12_09_100000_create_bu_digest_settings.php'))->up();
        $fresh = app(DigestSettings::class);

        expect($fresh->enabled)->toBeFalse()->and($fresh->frequency)->toBe('monthly')->and($fresh->message_stream)->toBe('broadcast')
            ->and($fresh->postmark_token)->toBeNull()->and($fresh->show_posts && $fresh->show_new_members && $fresh->show_groups)->toBeTrue();
    });

    it('refuses to run when switched on before Postmark is set up', function () {
        dgSettings(['postmark_token' => null]);

        expect(fn () => $this->artisan('bu:send-digests')->run())->toThrow(DigestNotConfigured::class);
        Bus::assertNotDispatched(SendDigest::class);
    });

    it('is on the schedule every hour', function () {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'bu:send-digests'));

        expect($event->expression)->toBe('0 * * * *');
    });

    it('covers a month or a week of content, ending at the member’s send time', function () {
        $until = CarbonImmutable::parse('2030-01-07 09:00:00', 'UTC');

        expect(Frequency::Monthly->since($until)->toDateString())->toBe('2029-12-07')
            ->and(Frequency::Weekly->since($until)->toDateString())->toBe('2029-12-31');
    });

    it('lets the sent job build and send the member’s digest', function () {
        Mail::fake();
        dgPost($this->fern, 'Fern to everyone', Level::Everyone);

        (new SendDigest($this->robin, now()->toImmutable()))->handle(app(DigestSender::class));

        Mail::assertSent(DigestMail::class, 1);
    });

    it('lets content follow frequency: a week leaves out a post from three weeks ago', function () {
        $old = dgPost($this->fern, 'Three weeks ago', Level::Everyone);
        $old->forceFill(['published_at' => now()->subWeeks(3)])->save();
        dgPost($this->fern, 'This week', Level::Everyone);

        expect(dgSays($this->robin)['posts'])->toEqualCanonicalizing(['Three weeks ago', 'This week']);

        dgSettings(['frequency' => 'weekly']);

        expect(dgSays($this->robin)['posts'])->toBe(['This week']);
    });
});

describe('the admin settings', function () {
    beforeEach(function () {
        $this->admin = dgSuperAdmin();
        $this->tenant = Team::query()->where('user_id', $this->admin->id)->firstOrFail();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($this->tenant);
    });

    it('sits under Community for super admins, and for nobody else', function () {
        $this->get(ManageDigest::getUrl(tenant: $this->tenant))->assertOk()->assertSee('Digest settings')->assertSee('Send test to me');
        expect(ManageDigest::getNavigationGroup())->toBe('Community')->and(ManageDigest::canAccess())->toBeTrue();

        $this->actingAs($this->robin->user);
        expect(ManageDigest::canAccess())->toBeFalse();
        Livewire::actingAs($this->robin->user)->test(ManageDigest::class)->assertForbidden();
    });

    it('saves the switch, frequency and sections, and keeps the token encrypted and out of the form', function () {
        Livewire::test(ManageDigest::class)
            ->assertFormSet(['enabled' => true, 'frequency' => 'monthly', 'show_posts' => true])
            ->assertDontSee('server-token-1234')->assertSee('1234')
            ->fillForm(['enabled' => false, 'frequency' => 'weekly', 'show_groups' => false, 'from_name' => 'Hello Team', 'postmark_token' => 'brand-new-token-9876'])
            ->call('save')->assertHasNoFormErrors();

        app()->forgetInstance(DigestSettings::class);
        $saved = app(DigestSettings::class);

        expect($saved->enabled)->toBeFalse()->and($saved->frequency)->toBe('weekly')->and($saved->show_groups)->toBeFalse()
            ->and($saved->from_name)->toBe('Hello Team')->and($saved->postmark_token)->toBe('brand-new-token-9876')
            ->and(DB::table('settings')->where('group', 'BU_digest')->where('name', 'postmark_token')->value('payload'))->not->toContain('brand-new-token-9876');

        // Saving again with the token field empty keeps the saved one.
        Livewire::test(ManageDigest::class)->assertDontSee('brand-new-token-9876')->assertSee('9876')->call('save')->assertHasNoFormErrors();
        app()->forgetInstance(DigestSettings::class);

        expect(app(DigestSettings::class)->postmark_token)->toBe('brand-new-token-9876');
    });

    it('refuses a frequency that is neither weekly nor monthly', function () {
        Livewire::test(ManageDigest::class)->fillForm(['frequency' => 'daily'])->call('save')->assertHasFormErrors(['frequency']);
    });

    it('sends a test to the admin only, even while the digest is off to members', function () {
        Mail::fake();
        dgSettings(['enabled' => false]);
        dgPost($this->fern, 'Fern to everyone', Level::Everyone);
        $this->actingAs($this->admin);

        Livewire::test(ManageDigest::class)->callAction('sendTest')->assertNotified('Test sent');

        Mail::assertSent(DigestMail::class, 1);
        Mail::assertSent(DigestMail::class, fn (DigestMail $mail) => $mail->hasTo($this->admin->email) && ! $mail->hasTo($this->robin->user->email));
    });

    it('sends the test even when there is nothing to say, so the wording can be read', function () {
        Mail::fake();

        Livewire::test(ManageDigest::class)->callAction('sendTest')->assertNotified('Test sent');

        Mail::assertSent(DigestMail::class, 1);
    });

    it('refuses the test, with a clear message, until Postmark is set up', function () {
        Mail::fake();
        dgSettings(['postmark_token' => null]);

        Livewire::test(ManageDigest::class)->callAction('sendTest')->assertNotified('The test was not sent');

        Mail::assertNothingSent();
    });
});

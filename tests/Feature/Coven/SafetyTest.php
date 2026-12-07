<?php

use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use App\Models\User;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\ReportsQueue;
use bu\Social\Livewire\RestrictMember;
use bu\Social\Livewire\SafetySettings;
use bu\Social\Livewire\SafetySheet;
use bu\Social\Privacy\Friendships;
use bu\Social\Safety\Mute;
use bu\Social\Safety\Mutes;
use bu\Social\Safety\Report;
use bu\Social\Safety\ReportAction;
use bu\Social\Safety\Reports;
use bu\Social\Safety\UrgentReportNotification;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Actions\CreateRelationship;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function safetyMember(string $name, string $handle, ?string $email = null): Profile
{
    $user = User::factory()->create(array_filter(['name' => $name, 'email' => $email, 'onboarding_completed_at' => now()]));
    $profile = app(ProfileRepository::class)->forUser($user->getKey());
    $profile->update(['handle' => $handle, 'visibility' => 'public']);

    return $profile->fresh(['user']);
}

function safetyPost(Profile $author, string $body): Publication
{
    Livewire::actingAs($author->user)->test(Composer::class)->set('body', $body)->call('publish')->assertHasNoErrors();

    return Publication::query()->where('author_profile_id', $author->getKey())->latest('created_at')->latest('id')->firstOrFail();
}

function safetyDiscussion(Community $group, Profile $author, string $title): GroupDiscussion
{
    return GroupDiscussion::query()->create([
        'community_id' => $group->getKey(), 'profile_id' => $author->getKey(),
        'title' => $title, 'body' => 'What helped you this week?',
    ]);
}

function safetyJoin(Profile $profile, Community $group): void
{
    Membership::query()->create(['community_id' => $group->getKey(), 'profile_id' => $profile->getKey(), 'status' => 'active']);
}

/** Friends both ways: posts default to the Friends level, so this is who sees them. */
function safetyFriends(Profile $a, Profile $b): void
{
    test()->actingAs($a->user);
    app(CreateRelationship::class)->follow($a, $b);
    app(Friendships::class)->request($a, $b);
    test()->actingAs($b->user);
    app(Friendships::class)->accept($b, $a);
}

/**
 * Livewire turns an abort() in a test call into an error response rather than throwing it,
 * except while mounting; accept either, but insist on the status.
 */
function safetyRefused(Closure $call, int $status): void
{
    try {
        $response = $call();
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe($status);

        return;
    }

    $response->assertStatus($status);
}

function safetySheet(Profile $viewer)
{
    return Livewire::actingAs($viewer->user)->test(SafetySheet::class);
}

beforeEach(function () {
    $this->seed(StarterGroupsSeeder::class);
    $this->group = Community::query()->where('slug', 'small-wins')->firstOrFail();
    config(['app.admin_emails' => ['keeper@example.test'], 'bu.safety.urgent_recipients' => []]);

    $this->keeper = safetyMember('Keeper', 'keeper', 'keeper@example.test');
    $this->ash = safetyMember('Ash Reed', 'ash');
    $this->rowan = safetyMember('Rowan Moon', 'rowan');

    safetyFriends($this->ash, $this->rowan);
    safetyJoin($this->ash, $this->group);
    safetyJoin($this->rowan, $this->group);
});

it('reports a post privately and absorbs a second report', function () {
    $post = safetyPost($this->rowan, 'Something unkind');

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'report', type: 'post', id: $post->id, handle: 'rowan', name: 'Rowan Moon')
        ->assertSet('open', true)
        ->assertSee('What’s wrong with this post?')
        ->assertSee('Rowan Moon will not be told who sent it')
        ->call('submitReport')
        ->assertHasErrors(['reason' => 'required'])
        ->set('reason', 'unkind')
        ->call('submitReport')
        ->assertHasNoErrors()
        ->assertSet('view', 'reported')
        ->assertSee('Thank you for telling us');

    $report = Report::query()->sole();
    expect($report->target_type)->toBe('post')
        ->and($report->target_author_profile_id)->toBe($this->rowan->getKey())
        ->and($report->priority)->toBe('normal')
        ->and($report->snapshot)->toMatchArray(['author' => 'rowan', 'body' => 'Something unkind']);

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'report', type: 'post', id: $post->id, handle: 'rowan')
        ->set('reason', 'spam')
        ->call('submitReport')
        ->assertSet('view', 'already');

    expect(Report::query()->count())->toBe(1);
});

it('asks for a few words when the reason is something else', function () {
    $post = safetyPost($this->rowan, 'Hmm');

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'report', type: 'post', id: $post->id, handle: 'rowan')
        ->set('reason', 'other')
        ->call('submitReport')
        ->assertHasErrors(['details' => 'required_if'])
        ->set('details', 'It names someone outside the group.')
        ->call('submitReport')
        ->assertHasNoErrors();

    expect(Report::query()->sole()->details)->toBe('It names someone outside the group.');
});

it('marks a worried report urgent and emails the people who moderate', function () {
    Notification::fake();
    $post = safetyPost($this->rowan, 'I do not think I can keep going');

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'report', type: 'post', id: $post->id, handle: 'rowan')
        ->set('reason', 'worried')
        ->assertSee('not an emergency service')
        ->call('submitReport')
        ->assertSet('view', 'reported')
        ->assertSee('a kind message to them can mean a lot');

    expect(Report::query()->sole()->priority)->toBe('urgent');
    Notification::assertSentOnDemand(UrgentReportNotification::class, function (UrgentReportNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
        $mail = $notification->toMail($notifiable);

        return $notifiable->routes['mail'] === ['keeper@example.test']
            && str_contains($mail->subject, 'worried')
            && str_contains((string) $mail->actionUrl, route('bu.safety.reports'));
    });
});

it('sends urgent reports to the configured safety inbox instead', function () {
    Notification::fake();
    config(['bu.safety.urgent_recipients' => ['care@example.test']]);
    $post = safetyPost($this->rowan, 'Rough night');

    $this->actingAs($this->ash->user);
    app(Reports::class)->report($this->ash, 'post', $post->id, 'worried');

    Notification::assertSentOnDemand(UrgentReportNotification::class, fn ($n, $c, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === ['care@example.test']);
});

it('does not email anyone for an ordinary report', function () {
    Notification::fake();
    $post = safetyPost($this->rowan, 'Buy my course');

    $this->actingAs($this->ash->user);
    app(Reports::class)->report($this->ash, 'post', $post->id, 'spam');

    Notification::assertNothingSent();
});

it('refuses reports on your own things and things you cannot see', function () {
    $own = safetyPost($this->ash, 'My own words');
    $stranger = safetyMember('Stranger', 'stranger');
    $hidden = safetyPost($stranger, 'Behind a block');
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $stranger->getKey(), 'target_profile_id' => $this->ash->getKey()]);

    $this->actingAs($this->ash->user);
    $reports = app(Reports::class);

    expect(fn () => $reports->report($this->ash, 'post', $own->id, 'spam'))->toThrow(HttpException::class)
        ->and(fn () => $reports->report($this->ash, 'post', $hidden->id, 'spam'))->toThrow(HttpException::class)
        ->and(fn () => $reports->report($this->ash, 'message', 'x', 'spam'))->toThrow(HttpException::class)
        ->and(fn () => $reports->report($this->ash, 'profile', 'not-a-uuid', 'spam'))->toThrow(HttpException::class)
        ->and(Report::query()->count())->toBe(0);
});

it('reports group discussions and replies only inside groups you belong to', function () {
    $discussion = safetyDiscussion($this->group, $this->rowan, 'A hard week');
    $reply = StarterGroupReply::query()->create([
        'community_id' => $this->group->getKey(), 'profile_id' => $this->rowan->getKey(),
        'group_discussion_id' => $discussion->getKey(), 'body' => 'A sharp reply',
    ]);
    $outsider = safetyMember('Outsider', 'outsider');

    $this->actingAs($this->ash->user);
    $reports = app(Reports::class);
    $reports->report($this->ash, 'discussion', (string) $discussion->getKey(), 'unkind');
    $reports->report($this->ash, 'reply', (string) $reply->getKey(), 'hate');

    expect(Report::query()->where('target_type', 'discussion')->sole()->snapshot)->toMatchArray(['group' => 'small-wins', 'title' => 'A hard week'])
        ->and(Report::query()->where('target_type', 'reply')->sole()->snapshot)->toMatchArray(['group' => 'small-wins', 'discussion' => $discussion->getKey(), 'body' => 'A sharp reply']);

    $this->actingAs($outsider->user);
    expect(fn () => $reports->report($outsider, 'discussion', (string) $discussion->getKey(), 'spam'))->toThrow(HttpException::class)
        ->and(fn () => $reports->report($outsider, 'reply', 'abc', 'spam'))->toThrow(HttpException::class);
});

it('reports a profile from the profile page menu', function () {
    $this->actingAs($this->ash->user)
        ->get(route('bu.profile', ['handle' => 'rowan']))
        ->assertOk()
        ->assertSee('Report Rowan Moon')
        ->assertSee('Mute Rowan Moon')
        ->assertSee('Block Rowan Moon');

    $this->get(route('bu.profile', ['handle' => 'ash']))->assertOk()->assertDontSee('Report Ash Reed');

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'report', type: 'profile', id: $this->rowan->getKey(), handle: 'rowan', name: 'Rowan Moon')
        ->assertSee('Report Rowan Moon')
        ->set('reason', 'spam')
        ->call('submitReport')
        ->assertSet('view', 'reported');

    expect(Report::query()->sole()->snapshot)->toMatchArray(['author' => 'rowan', 'name' => 'Rowan Moon']);
});

it('offers the menu on other people’s posts but not your own', function () {
    safetyPost($this->rowan, 'From Rowan');
    safetyPost($this->ash, 'From Ash');

    $html = $this->actingAs($this->ash->user)->get(route('bu.home'))->assertOk()->getContent();

    expect(substr_count($html, 'Report this post'))->toBe(1)
        ->and($html)->toContain('Mute Rowan Moon');
});

it('mutes someone out of the home feed with an undo', function () {
    safetyPost($this->rowan, 'A post from Rowan');
    safetyDiscussion($this->group, $this->rowan, 'Rowan asks the group');

    Livewire::actingAs($this->ash->user)->test(Home::class)->assertSee('A post from Rowan')->assertSee('Rowan asks the group');

    $sheet = safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'mute', type: 'post', id: 'x', handle: 'rowan', name: 'Rowan Moon')
        ->assertSet('open', false)
        ->assertSee('Muted Rowan Moon')
        ->assertDispatched('bu-safety-changed');

    Livewire::actingAs($this->ash->user)->test(Home::class)->assertDontSee('A post from Rowan')->assertDontSee('Rowan asks the group');

    $sheet->call('undo')->assertSet('toast', null);

    Livewire::actingAs($this->ash->user)->test(Home::class)->assertSee('A post from Rowan');
});

it('mutes a group’s talk without leaving it, and unmutes it', function () {
    safetyDiscussion($this->group, $this->rowan, 'Group chatter');

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'mute-group', type: 'group', id: (string) $this->group->getKey(), name: 'Small Wins')
        ->assertSee('Small Wins is muted');

    Livewire::actingAs($this->ash->user)->test(Home::class)->assertDontSee('Group chatter');
    $this->get(route('bu.groups.show', ['group' => 'small-wins']))->assertOk()->assertSee('Muted in your feed')->assertSee('Show in my feed');
    expect(Membership::query()->where('profile_id', $this->ash->getKey())->where('status', 'active')->exists())->toBeTrue();

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'unmute-group', type: 'group', id: (string) $this->group->getKey(), name: 'Small Wins')
        ->assertSee('Small Wins is back in your feed');

    Livewire::actingAs($this->ash->user)->test(Home::class)->assertSee('Group chatter');
});

it('refuses to act on yourself, unknown people and unknown actions', function () {
    safetyRefused(fn () => safetySheet($this->ash)->dispatch('bu-safety', action: 'mute', handle: 'ash'), 404);
    safetyRefused(fn () => safetySheet($this->ash)->dispatch('bu-safety', action: 'block', handle: 'nobody'), 404);
    safetyRefused(fn () => safetySheet($this->ash)->dispatch('bu-safety', action: 'explode', handle: 'rowan'), 404);
    safetyRefused(fn () => safetySheet($this->ash)->dispatch('bu-safety', action: 'mute-group', id: '999999'), 404);

    expect(Mute::query()->count())->toBe(0)->and(Block::query()->count())->toBe(0);
});

it('blocks after confirming, ending follows both ways', function () {
    $this->actingAs($this->rowan->user);
    app(CreateRelationship::class)->follow($this->rowan, $this->ash);

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'block', type: 'profile', id: $this->rowan->getKey(), handle: 'rowan', name: 'Rowan Moon')
        ->assertSet('view', 'block')
        ->assertSee('Block Rowan Moon?')
        ->assertSee('whatever privacy level either of you uses')
        ->call('confirmBlock')
        ->assertSet('view', 'blocked')
        ->assertDispatched('bu-safety-changed');

    expect(Block::query()->where('source_profile_id', $this->ash->getKey())->where('target_profile_id', $this->rowan->getKey())->exists())->toBeTrue()
        ->and(Relationship::query()->count())->toBe(0);

    $this->actingAs($this->ash->user)->get(route('bu.profile', ['handle' => 'rowan']))->assertNotFound();
});

it('offers mute and block after a report', function () {
    $post = safetyPost($this->rowan, 'Mean');

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'report', type: 'post', id: $post->id, handle: 'rowan', name: 'Rowan Moon')
        ->set('reason', 'unkind')
        ->call('submitReport')
        ->assertSee('You can also step back from Rowan Moon')
        ->call('muteAfterReport')
        ->assertSet('open', false)
        ->assertSee('Muted Rowan Moon')
        ->call('dismissToast')
        ->assertSet('toast', null);

    safetySheet($this->ash)
        ->dispatch('bu-safety', action: 'report', type: 'post', id: $post->id, handle: 'rowan')
        ->set('reason', 'unkind')
        ->call('submitReport')
        ->call('blockAfterReport')
        ->assertSet('view', 'block')
        ->call('close')
        ->assertSet('open', false);

    expect(app(Mutes::class)->isMuted($this->ash, Mute::PROFILE, $this->rowan->getKey()))->toBeTrue();
});

it('lists muted and blocked people and groups, each with an undo', function () {
    $wren = safetyMember('Wren Hale', 'wren');
    $mutes = app(Mutes::class);
    $mutes->muteProfile($this->ash, $this->rowan);
    $mutes->muteGroup($this->ash, (string) $this->group->getKey());
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->ash->getKey(), 'target_profile_id' => $wren->getKey()]);

    $this->actingAs($this->ash->user)->get(route('bu.safety.settings'))
        ->assertOk()
        ->assertSee('Muted and blocked')
        ->assertSeeInOrder(['Muted people', 'Rowan Moon', 'Blocked people', 'Wren Hale', 'Muted groups', 'Small Wins']);

    Livewire::actingAs($this->ash->user)->test(SafetySettings::class)
        ->call('unmute', Mute::PROFILE, $this->rowan->getKey())
        ->call('unmute', Mute::GROUP, (string) $this->group->getKey())
        ->call('unblock', $wren->getKey())
        ->assertSee('Nobody here.')
        ->assertSee('No muted groups.');

    expect(Mute::query()->count())->toBe(0)->and(Block::query()->count())->toBe(0);
});

it('does not let you lift a block someone else made', function () {
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->rowan->getKey(), 'target_profile_id' => $this->ash->getKey()]);

    safetyRefused(fn () => Livewire::actingAs($this->ash->user)->test(SafetySettings::class)->call('unblock', $this->rowan->getKey()), 404);
    safetyRefused(fn () => Livewire::actingAs($this->ash->user)->test(SafetySettings::class)->call('unmute', 'planet', '1'), 404);

    expect(Block::query()->count())->toBe(1);
});

it('keeps the reports queue to moderators', function () {
    $this->actingAs($this->ash->user)->get(route('bu.safety.reports'))->assertForbidden();
    $this->actingAs($this->keeper->user)->get(route('bu.safety.reports'))->assertOk()->assertSee('All quiet');
});

it('links moderators to the queue with a waiting count, and Settings to muted and blocked', function () {
    $post = safetyPost($this->rowan, 'Hmm');
    $this->actingAs($this->ash->user);
    app(Reports::class)->report($this->ash, 'post', $post->id, 'spam');

    $this->actingAs($this->keeper->user)->get(route('bu.home'))->assertOk()
        ->assertSee(route('bu.safety.reports'), false)
        ->assertSeeText('1 open report');

    $this->actingAs($this->ash->user)->get(route('bu.home'))->assertOk()
        ->assertDontSee(route('bu.safety.reports'), false);

    $this->get(route('bu.settings'))->assertOk()->assertSee(route('bu.safety.settings'), false);
});

it('lists urgent reports first, then oldest first', function () {
    $this->travelTo(now()->subHour());
    $first = safetyPost($this->rowan, 'First thing');
    $this->actingAs($this->ash->user);
    app(Reports::class)->report($this->ash, 'post', $first->id, 'spam');
    $this->travelBack();

    $second = safetyPost($this->rowan, 'Second thing');
    $this->actingAs($this->ash->user);
    app(Reports::class)->report($this->ash, 'post', $second->id, 'worried');

    Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)
        ->assertSeeInOrder(['Urgent', 'Second thing', 'Spam or a scam', 'First thing'])
        ->assertSee('Rowan Moon')
        ->assertSee('Ash Reed');
});

it('dismisses a report and settles every open report about the same thing', function () {
    $post = safetyPost($this->rowan, 'Contested');
    $wren = safetyMember('Wren Hale', 'wren');
    safetyFriends($wren, $this->rowan);
    $this->actingAs($wren->user);
    app(Reports::class)->report($wren, 'post', $post->id, 'unkind');
    $this->actingAs($this->ash->user);
    $report = app(Reports::class)->report($this->ash, 'post', $post->id, 'spam');

    Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)
        ->set("notes.{$report->id}", '  Disagreement, not abuse.  ')
        ->call('decide', $report->id, 'dismiss')
        ->assertSee('All quiet')
        ->set('show', 'closed')
        ->assertSee('Dismissed')
        ->assertSee('by Keeper');

    expect(Report::query()->where('state', 'dismissed')->count())->toBe(2)
        ->and(ReportAction::query()->where('note', 'Disagreement, not abuse.')->count())->toBe(2)
        ->and(Publication::query()->whereKey($post->id)->exists())->toBeTrue();

    safetyRefused(fn () => Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)->call('decide', $report->id, 'dismiss'), 409);
});

it('removes a reported post, discussion and reply', function () {
    $post = safetyPost($this->rowan, 'Remove me');
    $discussion = safetyDiscussion($this->group, $this->rowan, 'Remove this thread');
    $reply = StarterGroupReply::query()->create([
        'community_id' => $this->group->getKey(), 'profile_id' => $this->rowan->getKey(),
        'group_discussion_id' => null, 'body' => 'Remove this reply',
    ]);
    $this->actingAs($this->ash->user);
    $reports = app(Reports::class);
    $postReport = $reports->report($this->ash, 'post', $post->id, 'hate');
    $discussionReport = $reports->report($this->ash, 'discussion', (string) $discussion->getKey(), 'hate');
    $replyReport = $reports->report($this->ash, 'reply', (string) $reply->getKey(), 'hate');

    Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)
        ->assertSee(route('bu.groups.discussion', ['group' => 'small-wins', 'discussion' => $discussion->getKey()]), false)
        ->assertSee(route('bu.groups.show', ['group' => 'small-wins']), false)
        ->call('decide', $postReport->id, 'remove')
        ->call('decide', $discussionReport->id, 'remove')
        ->call('decide', $replyReport->id, 'remove')
        ->set('show', 'closed')
        ->assertSee('Removed')
        ->assertSee('No longer on the site')
        ->assertSee('Remove this thread');

    expect(Publication::query()->whereKey($post->id)->exists())->toBeFalse()
        ->and(Publication::withTrashed()->whereKey($post->id)->exists())->toBeTrue()
        ->and(GroupDiscussion::query()->whereKey($discussion->getKey())->exists())->toBeFalse()
        ->and(StarterGroupReply::query()->whereKey($reply->getKey())->exists())->toBeFalse();
});

it('cannot remove a profile, only suspend its owner', function () {
    $this->actingAs($this->ash->user);
    $report = app(Reports::class)->report($this->ash, 'profile', $this->rowan->getKey(), 'spam');

    safetyRefused(fn () => Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)->call('decide', $report->id, 'remove'), 422);
    safetyRefused(fn () => Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)->call('decide', $report->id, 'ban-forever'), 422);

    expect($report->fresh()->state)->toBe('open');

    // The queue's "suspend" is no longer a silent flag: it needs the reasons, so the bare action is refused.
    safetyRefused(fn () => Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)->call('decide', $report->id, 'suspend'), 422);
    expect($this->rowan->fresh()->lifecycle_state)->toBe('active');

    Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)
        ->assertSee(route('bu.profile', ['handle' => 'rowan']), false)
        ->assertSee('Pause or close account');

    Livewire::actingAs($this->keeper->user)->test(RestrictMember::class, ['profileId' => $this->rowan->getKey(), 'reportId' => $report->id])
        ->set('kind', 'ban')->set('memberReason', 'Repeated spam.')->set('privateReason', 'Spam in three groups.')
        ->call('restrict')->assertHasNoErrors();

    expect($this->rowan->fresh()->lifecycle_state)->toBe('suspended')
        ->and($report->fresh()->state)->toBe('resolved');
});

it('shows reported messages to moderators, read at the moment they look', function () {
    $this->actingAs($this->ash->user);
    $report = app(Reports::class)->file($this->ash, 'message', '00000000-0000-0000-0000-000000000000', $this->rowan->getKey(), 'unkind');

    Livewire::actingAs($this->keeper->user)->test(ReportsQueue::class)
        ->assertSee('Message')
        ->assertSee('This message is no longer available.');

    expect($report->target_type)->toBe('message');
});

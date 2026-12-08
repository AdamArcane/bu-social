<?php

use App\Models\User;
use bu\Social\Feed\MixedTimeline;
use bu\Social\Feed\PostInteractions;
use bu\Social\Feed\PostView;
use bu\Social\Livewire\Composer;
use bu\Social\Livewire\Home;
use bu\Social\Livewire\Notifications;
use bu\Social\Livewire\Post;
use bu\Social\Notifications\Notifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Engagement\Models\Engagement;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Liberu\SocialNetwork\SocialGraph\Models\Block;
use Livewire\Livewire;

/** @return array{User, Profile} */
function reactionMember(string $name): array
{
    $user = buMember($name);
    test()->actingAs($user);

    return [$user, app(GetProfile::class)->forUser($user->getKey())];
}

function reactionView(User $viewer, Publication $post): PostView
{
    test()->actingAs($viewer);

    return app(MixedTimeline::class)->post(app(GetProfile::class)->forUser($viewer->getKey()), (string) $post->getKey());
}

beforeEach(function () {
    [$this->ownerUser, $this->owner] = reactionMember('Rowan Ash');
    [$this->anaUser, $this->ana] = reactionMember('Ana Bell');
    [$this->benUser, $this->ben] = reactionMember('Ben Cole');

    Livewire::actingAs($this->ownerUser)->test(Composer::class)->set('body', 'A quiet morning.')->set('audience', 'public')->call('publish');
    $this->post = Publication::query()->where('body', 'A quiet morning.')->firstOrFail();
    $this->rows = fn () => Engagement::query()->where(['kind' => 'reaction', 'target_id' => $this->post->getKey()]);
});

it('offers the configured set with Like first, as the default', function () {
    $reactions = config('bu.reactions');

    expect(array_keys($reactions))->toBe(['like', 'hug', 'strength', 'proud', 'seen', 'me-too', 'laugh', 'sad'])
        ->and(config('social-network-engagement.reaction_types'))->toBe(array_keys($reactions));

    foreach ($reactions as $reaction) {
        expect($reaction['label'])->not->toBeEmpty()->and($reaction['emoji'])->not->toBeEmpty();
    }
});

it('renders a Like default, and a picker of emoji named only for screen readers', function () {
    $page = Livewire::actingAs($this->anaUser)->test(Post::class, ['post' => $this->post->getKey()]);

    $page->assertSeeHtml('data-default="like"')->assertSeeHtml('data-mine=""')
        ->assertSeeHtml('aria-label="Hug"')->assertSeeHtml('title="Sending strength"')->assertSeeHtml('>👍<');

    $page->call('react', $this->post->getKey(), 'hug')->assertSeeHtml('data-mine="hug"');
});

it('likes with the default and takes any reaction back', function () {
    $react = fn (?string $reaction) => Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $this->post->getKey(), $reaction);

    $react('like');
    expect(reactionView($this->anaUser, $this->post)->myReaction)->toBe('like');

    $react('strength');
    expect(reactionView($this->anaUser, $this->post)->myReaction)->toBe('strength');

    $react(null);
    expect(reactionView($this->anaUser, $this->post)->myReaction)->toBeNull();
});

it('gives each member one reaction they can change and take back', function () {
    $react = fn (?string $reaction) => Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $this->post->getKey(), $reaction);

    $react('seen');
    expect(($this->rows)()->pluck('reaction_type')->all())->toBe(['seen']);

    $react('seen');
    $react('hug');
    expect(($this->rows)()->pluck('reaction_type')->all())->toBe(['hug']);

    $react(null);
    expect(($this->rows)()->count())->toBe(0);
});

it('counts every reaction for everyone who can see the post, and marks your own', function () {
    Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $this->post->getKey(), 'seen');
    Livewire::actingAs($this->benUser)->test(Post::class, ['post' => $this->post->getKey()])->call('react', $this->post->getKey(), 'seen');
    Livewire::actingAs($this->ownerUser)->test(Home::class)->call('react', $this->post->getKey(), 'hug');

    expect(reactionView($this->anaUser, $this->post)->reactions)->toBe(['hug' => 1, 'seen' => 2])
        ->and(reactionView($this->anaUser, $this->post)->myReaction)->toBe('seen');

    Livewire::actingAs($this->benUser)->test(Post::class, ['post' => $this->post->getKey()])
        ->assertSee('I see you')->assertSee('Hug')->assertSeeHtml('aria-pressed="true"');
});

it('refuses a reaction that is not in the set', function () {
    $this->actingAs($this->anaUser);

    expect(fn () => app(PostInteractions::class)->react($this->ana, (string) $this->post->getKey(), 'adore'))->toThrow(InvalidArgumentException::class)
        ->and(($this->rows)()->count())->toBe(0);
});

it('hides reactions from blocked members and keeps unseen posts closed', function () {
    Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $this->post->getKey(), 'seen');
    Livewire::actingAs($this->benUser)->test(Home::class)->call('react', $this->post->getKey(), 'hug');
    Block::query()->create(['id' => (string) Str::uuid(), 'source_profile_id' => $this->ben->getKey(), 'target_profile_id' => $this->ana->getKey()]);

    expect(reactionView($this->benUser, $this->post)->reactions)->toBe(['hug' => 1])
        ->and(reactionView($this->ownerUser, $this->post)->reactions)->toBe(['hug' => 1, 'seen' => 1]);

    Livewire::actingAs($this->ownerUser)->test(Composer::class)->set('body', 'Only for me.')->set('audience', 'private')->call('publish');
    $mine = Publication::query()->where('body', 'Only for me.')->firstOrFail();
    Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $mine->getKey(), 'seen')->assertNotFound();
});

it('tells the author once, quietly, and not when a reaction is changed', function () {
    $react = fn (?string $reaction) => Livewire::actingAs($this->anaUser)->test(Home::class)->call('react', $this->post->getKey(), $reaction);

    $react('seen');
    $react('hug');
    $react(null);
    $react('proud');

    expect(SocialNotification::query()->where('kind', Notifier::POST_REACTED)->count())->toBe(1);

    Livewire::actingAs($this->ownerUser)->test(Notifications::class)->assertSee('Ana Bell reacted to your post.')->assertDontSee('hug');
});

it('turns every like into I see you, keeps one reaction per member and renames what points at likes', function () {
    $post = (string) $this->post->getKey();
    $old = now()->subYear()->startOfSecond();
    $engagement = fn (Profile $actor, string $type, $at) => DB::table('social_engagements')->insert([
        'id' => (string) Str::uuid(), 'actor_profile_id' => $actor->getKey(), 'target_type' => 'publication', 'target_id' => $post,
        'kind' => 'reaction', 'reaction_type' => $type, 'created_at' => $at, 'updated_at' => $at,
    ]);
    $engagement($this->ana, 'like', $old);
    $engagement($this->ben, 'love', $old->copy()->addDay());
    $engagement($this->ben, 'like', $old->copy()->addDays(2));
    DB::table('social_notifications')->insert(['id' => (string) Str::uuid(), 'profile_id' => $this->owner->getKey(), 'kind' => 'bu.post_liked', 'group_key' => "bu.post_liked:$post", 'state' => 'unread', 'channel' => 'in_app', 'created_at' => $old, 'updated_at' => $old]);
    DB::table('BU_notification_preferences')->insert(['profile_id' => $this->ana->getKey(), 'kind' => 'likes', 'channel' => 'in_app', 'enabled' => false, 'created_at' => $old, 'updated_at' => $old]);

    $migration = require base_path('packages/bu-social/database/migrations/2026_12_08_200000_convert_likes_to_reactions.php');
    $migration->up();

    $rows = ($this->rows)()->get()->keyBy('actor_profile_id');
    expect($rows)->toHaveCount(2)
        ->and($rows->pluck('reaction_type')->unique()->all())->toBe(['seen'])
        ->and($rows[$this->ana->getKey()]->created_at->equalTo($old))->toBeTrue()
        ->and($rows[$this->ben->getKey()]->created_at->equalTo($old->copy()->addDay()))->toBeTrue()
        ->and(SocialNotification::query()->first()->only(['kind', 'group_key']))->toBe(['kind' => 'bu.post_reacted', 'group_key' => "bu.post_reacted:$post"])
        ->and(DB::table('BU_notification_preferences')->value('kind'))->toBe('reactions');

    $migration->down();

    expect(($this->rows)()->pluck('reaction_type')->unique()->all())->toBe(['like'])
        ->and(SocialNotification::query()->value('kind'))->toBe('bu.post_liked')
        ->and(DB::table('BU_notification_preferences')->value('kind'))->toBe('likes');
});

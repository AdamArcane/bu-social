<?php

use App\Filament\App\Pages\Dashboard;
use App\Models\GroupDiscussion;
use App\Models\User;
use Coven\Social\Livewire\Group;
use Coven\Social\Livewire\Groups;
use Database\Seeders\StarterGroupsSeeder;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Livewire\Livewire;

it('opens the home feed for members who finished onboarding', function () {
    $url = route('filament.app.pages.home-feed');
    $this->get($url)->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));
    $this->get(route('dashboard'))->assertRedirect(route('coven.home'));
    $this->get($url)
        ->assertOk()
        ->assertSee('Latest from your groups')
        ->assertSee('New discussions will appear here');
});

it('shows posts from active memberships in newest-first order and removes them after leaving', function () {
    $this->seed(StarterGroupsSeeder::class);
    $viewer = User::factory()->create(['onboarding_completed_at' => now()]);
    $this->actingAs($viewer);
    $profiles = app(ProfileRepository::class);
    $member = $profiles->forUser($viewer->getKey());

    $groups = Community::query()->get()->keyBy('slug');
    foreach (['work-in-progress', 'small-wins'] as $slug) {
        Livewire::test(Groups::class)->call('join', $slug);
    }

    $post = function (string $slug, string $title, int $minutesAgo) use ($groups): GroupDiscussion {
        $group = $groups->get($slug);
        $discussion = new GroupDiscussion([
            'community_id' => $group->getKey(),
            'profile_id' => $group->owner_profile_id,
            'title' => $title,
            'body' => 'Notes from the group.',
        ]);
        $discussion->created_at = now()->subMinutes($minutesAgo);
        $discussion->save();

        return $discussion;
    };

    $newest = $post('small-wins', 'Finally took a walk', 1);
    $post('work-in-progress', 'A short check-in', 10);
    $post('the-front-porch', 'Hidden porch post', 0);
    $beginner = $groups->get('the-front-porch');
    Membership::query()->create([
        'community_id' => $beginner->getKey(),
        'profile_id' => $member->getKey(),
        'status' => 'pending',
    ]);

    $url = route('filament.app.pages.home-feed');
    $discussionUrl = route('coven.groups.discussion', ['group' => 'small-wins', 'discussion' => $newest->getKey()]);
    $this->get($url)->assertOk()
        ->assertSeeInOrder(['Finally took a walk', 'A short check-in'])
        ->assertSeeInOrder(['Your groups', $groups->get('small-wins')->name, $groups->get('work-in-progress')->name, 'Find a group'])
        ->assertSee($discussionUrl)
        ->assertDontSee('Hidden porch post');
    $this->get($discussionUrl)->assertOk()->assertSee('Finally took a walk');

    Livewire::test(Group::class, ['group' => 'small-wins'])->call('leave');

    $this->get($url)->assertSee('A short check-in')->assertDontSee('Finally took a walk');
    $this->get($discussionUrl)->assertNotFound();

    $member->blockedProfiles()->attach($groups->get('work-in-progress')->owner_profile_id);
    $this->get($url)->assertDontSee('A short check-in');
});

it('paginates older posts from the same group', function () {
    $this->seed(StarterGroupsSeeder::class);
    $this->actingAs(User::factory()->create());
    Livewire::test(Groups::class)->call('join', 'work-in-progress');

    $group = Community::query()->where('slug', 'work-in-progress')->firstOrFail();
    foreach (range(1, 16) as $number) {
        GroupDiscussion::query()->create([
            'community_id' => $group->getKey(),
            'profile_id' => $group->owner_profile_id,
            'title' => sprintf('Discussion %02d', $number),
            'body' => 'Notes from the group.',
        ]);
    }

    Livewire::test(Dashboard::class)
        ->assertSee('Discussion 16')
        ->assertDontSee('Discussion 01')
        ->call('nextPage')
        ->assertSee('Discussion 01')
        ->assertDontSee('Discussion 16');
});

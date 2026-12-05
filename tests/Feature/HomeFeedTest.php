<?php

use App\Filament\App\Pages\Dashboard;
use App\Filament\App\Pages\StarterGroups;
use App\Models\GroupDiscussion;
use App\Models\User;
use Database\Seeders\StarterGroupsSeeder;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Contracts\ProfileRepository;
use Livewire\Livewire;

it('opens the home feed for members who finished onboarding', function () {
    $url = route('filament.app.pages.home-feed');
    $this->get($url)->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));
    $this->get(route('dashboard'))->assertRedirect($url);
    $this->get($url)
        ->assertOk()
        ->assertSee('Latest from your groups')
        ->assertSee('New discussions will appear here');
});

it('shows posts from active memberships in newest-first order and removes them after leaving', function () {
    $this->seed(StarterGroupsSeeder::class);
    $viewer = User::factory()->create();
    $this->actingAs($viewer);
    $profiles = app(ProfileRepository::class);
    $member = $profiles->forUser($viewer->getKey());

    $groups = Community::query()->get()->keyBy('slug');
    foreach (['tarot-study', 'seasonal-practice'] as $slug) {
        Livewire::test(StarterGroups::class)->call('join', $slug);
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

    $newest = $post('seasonal-practice', 'Solstice reading', 1);
    $post('tarot-study', 'Tarot journal', 10);
    $post('beginner-questions', 'Hidden beginner post', 0);
    $beginner = $groups->get('beginner-questions');
    Membership::query()->create([
        'community_id' => $beginner->getKey(),
        'profile_id' => $member->getKey(),
        'status' => 'pending',
    ]);

    $url = route('filament.app.pages.home-feed');
    $discussionUrl = route('filament.app.pages.starter-groups', ['group' => 'seasonal-practice', 'discussion' => $newest->getKey()]);
    $this->get($url)->assertOk()
        ->assertSeeInOrder(['Solstice reading', 'Tarot journal'])
        ->assertSee($discussionUrl)
        ->assertDontSee('Hidden beginner post');
    $this->get($discussionUrl)->assertOk()->assertSee('Solstice reading');

    Livewire::withQueryParams(['group' => 'seasonal-practice'])->test(StarterGroups::class)->call('leave');

    $this->get($url)->assertSee('Tarot journal')->assertDontSee('Solstice reading');
    $this->get($discussionUrl)->assertNotFound();

    $member->blockedProfiles()->attach($groups->get('tarot-study')->owner_profile_id);
    $this->get($url)->assertDontSee('Tarot journal');
});

it('paginates older posts from the same group', function () {
    $this->seed(StarterGroupsSeeder::class);
    $this->actingAs(User::factory()->create());
    Livewire::test(StarterGroups::class)->call('join', 'tarot-study');

    $group = Community::query()->where('slug', 'tarot-study')->firstOrFail();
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

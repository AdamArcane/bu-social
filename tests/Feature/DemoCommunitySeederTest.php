<?php

use App\Models\GroupDiscussion;
use App\Models\StarterGroupReply;
use App\Models\User;
use Database\Seeders\DemoCommunitySeeder;
use Illuminate\Support\Facades\Artisan;
use Liberu\SocialNetwork\Communities\Models\Community;
use Liberu\SocialNetwork\Communities\Models\Membership;
use Liberu\SocialNetwork\Profiles\Models\Profile;
use Liberu\SocialNetwork\SocialGraph\Models\Relationship;

it('seeds a browseable demo community without duplicating it on repeat runs', function () {
    $this->seed(DemoCommunitySeeder::class);
    $this->seed(DemoCommunitySeeder::class);

    $demo = User::query()->where('email', DemoCommunitySeeder::PREVIEW_EMAIL)->sole();
    $demoProfile = Profile::query()->where('user_id', $demo->getKey())->sole();
    $porch = Community::query()->where('slug', 'the-front-porch')->sole();
    $discussion = GroupDiscussion::query()->where('community_id', $porch->getKey())->latest('id')->firstOrFail();

    expect($demo->onboarding_completed_at)->not->toBeNull()
        ->and($demo->hasAdminAccess())->toBeFalse()
        ->and(User::query()->where('email', 'like', '%@demo.coven-social.invalid')->count())->toBe(15)
        ->and(Membership::query()->where('profile_id', $demoProfile->getKey())->count())->toBe(5)
        ->and(Relationship::query()->count())->toBe(16)
        ->and(Community::query()->count())->toBe(8)
        ->and(GroupDiscussion::query()->count())->toBe(32)
        ->and(StarterGroupReply::query()->count())->toBe(64);

    $this->actingAs($demo)
        ->get(route('filament.app.pages.home-feed'))
        ->assertOk()
        ->assertSee('Introductions for people who hate introductions')
        ->assertDontSee('One good thing I heard on tonight’s bus');

    $this->get(route('filament.app.pages.starter-groups', ['group' => $porch->slug, 'discussion' => $discussion->getKey()]))
        ->assertOk()
        ->assertSee('You don’t have to fit in to belong.')
        ->assertSee('A blurry photo of my cat halfway inside a paper bag.');
});

it('refuses to seed demo accounts in production', function () {
    $this->app->instance('env', 'production');

    expect(fn () => Artisan::call('db:seed', ['--class' => DemoCommunitySeeder::class, '--force' => true]))
        ->toThrow(RuntimeException::class, 'Demo community data can only be seeded in local and testing environments.');

    expect(User::query()->where('email', DemoCommunitySeeder::PREVIEW_EMAIL)->exists())->toBeFalse();
});

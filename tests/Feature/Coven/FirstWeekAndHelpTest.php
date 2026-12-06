<?php

use App\Models\StarterGroupReply;
use App\Models\User;
use App\Support\StarterGroupAccess;
use App\Support\StarterGroupActions;
use bu\Social\Livewire\Home;
use bu\Social\Onboarding\MemberOnboarding;
use bu\Social\Support\Navigation;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;

it('shows the guidelines and support pages to anyone, signed in or not', function () {
    $this->get(route('bu.guidelines'))
        ->assertOk()
        ->assertSee('Community guidelines')
        ->assertSee(config('bu.brand.name'))
        ->assertSee(route('bu.support'), false)
        ->assertSee(route('login'), false);

    $this->get(route('bu.support'))
        ->assertOk()
        ->assertSee('You do not have to go through this alone')
        ->assertSee('tel:988', false)
        ->assertSee('https://findahelpline.com/', false)
        ->assertSee('not monitored around the clock');

    $this->actingAs(buMember())
        ->get(route('bu.support'))
        ->assertOk()
        ->assertSee(route('bu.home'), false)
        ->assertDontSee(route('login'), false);
});

it('reads support resources from config, so they can be localised', function () {
    config(['bu.support.resources' => [[
        'name' => 'Samaritans',
        'region' => 'United Kingdom',
        'detail' => 'Call 116 123, any time.',
        'actions' => [['label' => 'Call 116 123', 'href' => 'tel:116123', 'icon' => 'phone']],
    ]], 'bu.support.emergency' => null]);

    $this->get(route('bu.support'))
        ->assertOk()
        ->assertSee('Samaritans')
        ->assertSee('tel:116123', false)
        ->assertDontSee('tel:988', false)
        ->assertDontSee('immediate danger');
});

it('lists muted and blocked, the guidelines, support and the donation page under Help in More', function () {
    $this->actingAs(buMember());

    $help = collect(Navigation::directory())->firstWhere('label', 'Help');

    expect($help)->not->toBeNull()
        ->and(collect($help['items'])->pluck('url')->all())->toBe([route('bu.safety.settings'), route('bu.guidelines'), route('bu.support'), route('bu.support-us')]);
});

it('walks a new member through their first week, then gets out of the way', function () {
    $this->seed(StarterGroupsSeeder::class);
    $user = buMember();
    $this->actingAs($user);
    $profile = app(GetProfile::class)->forUser($user->id);

    Livewire::test(Home::class)
        ->assertSee('Settling in')
        ->assertSee('0 of 3 done')
        ->assertSee('Say hello in The Front Porch')
        ->assertSee(route('bu.groups.show', ['group' => 'the-front-porch']), false)
        ->assertSee(route('bu.support'), false);

    $profile->update(['bio' => 'Here for the quiet.']);
    app(StarterGroupActions::class)->join($profile, 'the-front-porch');
    StarterGroupReply::query()->create([
        'community_id' => StarterGroupAccess::groups()->where('slug', 'the-front-porch')->value('id'),
        'profile_id' => $profile->getKey(),
        'body' => 'Hello, everyone.',
    ]);

    Livewire::test(Home::class)->assertSee('2 of 3 done');

    Publication::query()->create([
        'id' => (string) Str::uuid(),
        'author_profile_id' => $profile->getKey(),
        'body' => 'First post.',
        'state' => 'published',
        'published_at' => now(),
    ]);

    Livewire::test(Home::class)->assertDontSee('Settling in');
});

it('can be dismissed, and is not shown to members past their first fortnight', function () {
    $user = buMember();
    $this->actingAs($user);

    Livewire::test(Home::class)
        ->assertSee('Settling in')
        ->call('dismissFirstWeek')
        ->assertDontSee('Settling in');

    expect(MemberOnboarding::query()->where('user_id', $user->id)->value('first_week_dismissed_at'))->not->toBeNull();

    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()->subDays(15)]));
    Livewire::test(Home::class)->assertDontSee('Settling in');
});

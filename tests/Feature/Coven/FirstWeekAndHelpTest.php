<?php

use App\Models\StarterGroupReply;
use App\Models\User;
use App\Support\StarterGroupAccess;
use App\Support\StarterGroupActions;
use Coven\Social\Livewire\Home;
use Coven\Social\Onboarding\MemberOnboarding;
use Coven\Social\Support\Navigation;
use Database\Seeders\StarterGroupsSeeder;
use Illuminate\Support\Str;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Liberu\SocialNetwork\Publishing\Models\Publication;
use Livewire\Livewire;

it('shows the guidelines and support pages to anyone, signed in or not', function () {
    $this->get(route('coven.guidelines'))
        ->assertOk()
        ->assertSee('Community guidelines')
        ->assertSee(config('coven.brand.name'))
        ->assertSee(route('coven.support'), false)
        ->assertSee(route('login'), false);

    $this->get(route('coven.support'))
        ->assertOk()
        ->assertSee('You do not have to go through this alone')
        ->assertSee('tel:988', false)
        ->assertSee('https://findahelpline.com/', false)
        ->assertSee('not monitored around the clock');

    $this->actingAs(covenMember())
        ->get(route('coven.support'))
        ->assertOk()
        ->assertSee(route('coven.home'), false)
        ->assertDontSee(route('login'), false);
});

it('reads support resources from config, so they can be localised', function () {
    config(['coven.support.resources' => [[
        'name' => 'Samaritans',
        'region' => 'United Kingdom',
        'detail' => 'Call 116 123, any time.',
        'actions' => [['label' => 'Call 116 123', 'href' => 'tel:116123', 'icon' => 'phone']],
    ]], 'coven.support.emergency' => null]);

    $this->get(route('coven.support'))
        ->assertOk()
        ->assertSee('Samaritans')
        ->assertSee('tel:116123', false)
        ->assertDontSee('tel:988', false)
        ->assertDontSee('immediate danger');
});

it('lists muted and blocked, the guidelines, support and the donation page under Help in More', function () {
    $this->actingAs(covenMember());

    $help = collect(Navigation::directory())->firstWhere('label', 'Help');

    expect($help)->not->toBeNull()
        ->and(collect($help['items'])->pluck('url')->all())->toBe([route('coven.safety.settings'), route('coven.guidelines'), route('coven.support'), route('coven.support-us')]);
});

it('walks a new member through their first week, then gets out of the way', function () {
    $this->seed(StarterGroupsSeeder::class);
    $user = covenMember();
    $this->actingAs($user);
    $profile = app(GetProfile::class)->forUser($user->id);

    Livewire::test(Home::class)
        ->assertSee('Settling in')
        ->assertSee('0 of 3 done')
        ->assertSee('Say hello in The Front Porch')
        ->assertSee(route('coven.groups.show', ['group' => 'the-front-porch']), false)
        ->assertSee(route('coven.support'), false);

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
    $user = covenMember();
    $this->actingAs($user);

    Livewire::test(Home::class)
        ->assertSee('Settling in')
        ->call('dismissFirstWeek')
        ->assertDontSee('Settling in');

    expect(MemberOnboarding::query()->where('user_id', $user->id)->value('first_week_dismissed_at'))->not->toBeNull();

    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()->subDays(15)]));
    Livewire::test(Home::class)->assertDontSee('Settling in');
});

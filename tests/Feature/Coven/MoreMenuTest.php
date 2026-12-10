<?php

use App\Models\User;
use bu\Social\Support\Navigation;

function directoryUrls(): array
{
    return collect(Navigation::directory())->flatMap(fn (array $group) => array_column($group['items'], 'url'))->all();
}

it('offers the member\'s own pages, help and the main site, and nothing from the app panel', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    $directory = Navigation::directory();
    $urls = directoryUrls();

    expect(array_column($directory, 'label'))->toBe(['Just for you', 'Help', 'Elsewhere'])
        ->and($urls)->toContain(route('bu.invite'), route('bu.kind-words'), route('bu.reflections'), route('bu.guidelines'), route('bu.support'), config('bu.brand.parent.url'))
        ->and($urls)->not->toContain(
            route('bu.safety.settings'),
            route('bu.privacy'),
            route('bu.settings'),
            route('filament.app.pages.communities'),
            route('filament.app.pages.events'),
            route('filament.app.pages.search'),
            route('filament.app.pages.account-security'),
        );
});

it('offers nothing to guests', function () {
    expect(Navigation::directory())->toBe([]);
});

it('shows the More sheet in the shell', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    $this->get(route('bu.home'))
        ->assertOk()
        ->assertSee('aria-labelledby="bu-more-title"', false)
        ->assertSee('x-trap.inert.noscroll="open"', false)
        ->assertSee('href="'.route('bu.kind-words').'"', false);
});

it('puts More in the desktop header and as the last phone tab, not in the phone header', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    $html = $this->get(route('bu.home'))->assertOk()->getContent();
    $header = str($html)->after('<header class="pt-safe')->before('</header>');
    $tabBar = str($html)->after('fixed inset-x-0 bottom-0')->before('</nav>');

    expect(substr_count($html, "\$dispatch('bu-more', { opener: \$el })"))->toBe(2)
        ->and((string) $header)->not->toContain('bu-more')
        ->and((string) $tabBar)->toContain('bu-more')
        ->and(str((string) $tabBar)->afterLast('href=')->toString())->toContain('bu-more');
});

it('puts settings in the account menu once, and no longer repeats them in More', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    $html = $this->get(route('bu.home'))->assertOk()->getContent();
    $menu = (string) str($html)->after('aria-haspopup="menu"')->before('Sign out');

    expect($menu)->toContain('href="'.route('bu.settings').'"')
        ->and($menu)->toContain('href="'.route('bu.settings.profile').'"')
        ->and($menu)->not->toContain(route('bu.privacy'))
        ->and($menu)->not->toContain(route('bu.safety.settings'))
        ->and($menu)->not->toContain(route('profile.show'));
});

it('lists every setting on the Settings page', function () {
    $this->actingAs(User::factory()->withPersonalTeam()->create(['onboarding_completed_at' => now()]));

    $this->get(route('bu.settings'))->assertOk()
        ->assertSeeInOrder(['Notifications', 'Messages', 'Privacy and your Circle', 'Muted and blocked', 'Account & security', 'Live updates', 'Delete your account'])
        ->assertSee(route('bu.settings.notifications'), false)
        ->assertSee(route('bu.messages.settings'), false)
        ->assertSee(route('bu.privacy'), false)
        ->assertSee(route('bu.safety.settings'), false)
        ->assertSee(route('profile.show'), false);
});

it('keeps guests out of Settings', function () {
    $this->get(route('bu.settings'))->assertRedirect(route('login'));
});

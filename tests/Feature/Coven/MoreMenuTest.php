<?php

use App\Models\User;
use Coven\Social\Support\Navigation;

function directoryUrls(): array
{
    return collect(Navigation::directory())->flatMap(fn (array $group) => array_column($group['items'], 'url'))->all();
}

it('lists the app panel pages a member can open, grouped', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    $directory = Navigation::directory();
    $urls = directoryUrls();

    expect(array_column($directory, 'label'))->toContain('Discover', 'Connect')
        ->and($urls)->toContain(route('filament.app.pages.communities'), route('filament.app.pages.events'), route('filament.app.pages.search'));
});

it('leaves out pages the shell already covers and ones a member cannot open', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    expect(directoryUrls())->not->toContain(
        route('filament.app.pages.member-search'),
        route('filament.app.pages.starter-groups'),
        route('filament.app.pages.entries'),
        route('filament.app.pages.notifications'),
        route('filament.app.pages.conversations'),
        route('filament.app.pages.edit-profile'),
        route('filament.app.pages.publications'),
        route('filament.app.pages.dashboard'),
    );
});

it('offers nothing to guests', function () {
    expect(Navigation::directory())->toBe([]);
});

it('shows the More sheet in the shell', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    $this->get(route('coven.home'))
        ->assertOk()
        ->assertSee('aria-labelledby="coven-more-title"', false)
        ->assertSee('x-trap.inert.noscroll="open"', false)
        ->assertSee('href="'.route('filament.app.pages.events').'"', false);
});

it('puts More in the desktop rail and as the last phone tab, not in the phone header', function () {
    $this->actingAs(User::factory()->create(['onboarding_completed_at' => now()]));

    $html = $this->get(route('coven.home'))->assertOk()->getContent();
    $header = str($html)->between('<header', '</header>');
    $tabBar = str($html)->after('fixed inset-x-0 bottom-0')->before('</nav>');

    expect(substr_count($html, "\$dispatch('coven-more', { opener: \$el })"))->toBe(2)
        ->and((string) $header)->not->toContain('coven-more')
        ->and((string) $tabBar)->toContain('coven-more')
        ->and(str((string) $tabBar)->afterLast('href=')->toString())->toContain('coven-more');
});

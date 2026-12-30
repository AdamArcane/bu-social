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

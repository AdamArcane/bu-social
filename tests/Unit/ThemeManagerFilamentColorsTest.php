<?php

use App\Support\ThemeColors;
use Filament\Support\Colors\Color;

it('maps the default theme primary color to the Amber Filament palette', function () {
    config(['theme.default' => 'default']);
    $colors = app(ThemeColors::class)->forSite();

    expect($colors)->toHaveKey('primary');
    expect($colors['primary'])->toBe(Color::Amber);
});

<?php

declare(strict_types=1);

namespace Coven\Social\Support;

use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * The shell's destinations. A destination whose route does not exist yet is left out,
 * so the nav never offers a page that is not built.
 */
final class Navigation
{
    /** @return list<array{label: string, route: string, icon: string, active: bool}> */
    public static function primary(): array
    {
        $items = [
            ['label' => __('Home'), 'route' => 'coven.home', 'icon' => 'home'],
            ['label' => __('Community'), 'route' => 'filament.app.pages.home-feed', 'icon' => 'globe'],
            ['label' => __('Groups'), 'route' => 'filament.app.pages.starter-groups', 'icon' => 'users'],
            ['label' => __('People'), 'route' => 'filament.app.pages.member-search', 'icon' => 'search'],
            ['label' => __('Discover'), 'route' => 'coven.discover', 'icon' => 'compass'],
            ['label' => __('Notifications'), 'route' => 'coven.notifications', 'icon' => 'bell'],
            ['label' => __('Profile'), 'route' => 'coven.profile.self', 'icon' => 'user'],
        ];

        return array_values(array_map(
            fn (array $item): array => $item + ['active' => request()->routeIs($item['route'], $item['route'].'.*')],
            array_filter($items, fn (array $item): bool => Route::has($item['route'])),
        ));
    }

    /** Filament's user panel, which keeps account settings. */
    public static function settingsUrl(): ?string
    {
        return self::panelUrl('app');
    }

    public static function adminUrl(?Authenticatable $user): ?string
    {
        if ($user === null || ! method_exists($user, 'canAccessPanel')) {
            return null;
        }

        try {
            $panel = Filament::getPanel('admin');

            return $user->canAccessPanel($panel) ? url('/'.$panel->getPath()) : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function panelUrl(string $id): ?string
    {
        try {
            return url('/'.Filament::getPanel($id)->getPath());
        } catch (Throwable) {
            return null;
        }
    }
}

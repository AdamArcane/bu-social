<?php

declare(strict_types=1);

namespace Coven\Social\Support;

use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;
use Liberu\SocialNetwork\Messaging\Filament\Pages\Conversations;
use Liberu\SocialNetwork\Notifications\Filament\Pages\Notifications;
use Liberu\SocialNetwork\Notifications\Models\SocialNotification;
use Liberu\SocialNetwork\Profiles\Actions\GetProfile;
use Throwable;

/**
 * The shell's destinations. A destination whose route does not exist yet is left out,
 * so the nav never offers a page that is not built.
 */
final class Navigation
{
    /**
     * The three main places. On phones they are the tab bar, with "share" in the middle.
     *
     * @return list<array{label: string, route: string, icon: string, active: bool}>
     */
    public static function primary(): array
    {
        return self::resolve([
            ['label' => __('Home'), 'route' => 'coven.home', 'icon' => 'home', 'also' => ['coven.post']],
            ['label' => __('Groups'), 'route' => 'coven.groups', 'icon' => 'compass', 'also' => ['coven.groups.*']],
            ['label' => __('People'), 'route' => 'coven.people', 'icon' => 'users', 'also' => ['coven.profile']],
        ]);
    }

    /**
     * Notifications and messages: icons in the phone header, rail items on desktop.
     * They still open the /app pages until those move into the shell.
     *
     * @return list<array{label: string, route: string, icon: string, active: bool, count: int}>
     */
    public static function secondary(): array
    {
        $items = [];

        if (self::pageAvailable('filament.app.pages.notifications', Notifications::class)) {
            $items[] = ['label' => __('Notifications'), 'route' => 'filament.app.pages.notifications', 'icon' => 'bell', 'also' => [], 'count' => self::unreadNotifications()];
        }

        if (self::pageAvailable('filament.app.pages.conversations', Conversations::class)) {
            $items[] = ['label' => __('Messages'), 'route' => 'filament.app.pages.conversations', 'icon' => 'message', 'also' => [], 'count' => 0];
        }

        return self::resolve($items);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function resolve(array $items): array
    {
        $items = array_filter($items, fn (array $item): bool => Route::has($item['route']));

        return array_values(array_map(function (array $item): array {
            $item['active'] = request()->routeIs($item['route'], ...$item['also']);
            unset($item['also']);

            return $item;
        }, $items));
    }

    /** @param  class-string  $page */
    private static function pageAvailable(string $route, string $page): bool
    {
        try {
            return Route::has($route) && class_exists($page) && $page::canAccess();
        } catch (Throwable) {
            return false;
        }
    }

    private static function unreadNotifications(): int
    {
        if (! auth()->check() || ! class_exists(SocialNotification::class)) {
            return 0;
        }

        try {
            $profile = app(GetProfile::class)->forUser((int) auth()->id());

            return SocialNotification::query()->where('profile_id', $profile->getKey())->where('state', 'unread')->count();
        } catch (Throwable) {
            return 0;
        }
    }

    /** Profile settings (bio, visibility), which stay in the /app panel for now. */
    public static function settingsUrl(): ?string
    {
        return Route::has('filament.app.pages.edit-profile') ? route('filament.app.pages.edit-profile') : null;
    }

    /** Sign-in details, password, two-factor and sessions: Jetstream's profile page, inside the shell. */
    public static function accountUrl(): ?string
    {
        return Route::has('profile.show') ? route('profile.show') : null;
    }

    public static function ownProfileUrl(): ?string
    {
        if (! auth()->check() || ! Route::has('coven.profile')) {
            return null;
        }

        try {
            return route('coven.profile', ['handle' => app(GetProfile::class)->forUser((int) auth()->id())->handle]);
        } catch (Throwable) {
            return null;
        }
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
}

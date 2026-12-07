<?php

declare(strict_types=1);

namespace bu\Social\Support;

use App\Support\PanelNavigation;
use bu\Social\Donations\Donations;
use bu\Social\Messaging\Inbox;
use bu\Social\Safety\Moderators;
use bu\Social\Safety\Report;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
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
            ['label' => __('Home'), 'route' => 'bu.home', 'icon' => 'home', 'also' => ['bu.post']],
            ['label' => __('Groups'), 'route' => 'bu.groups', 'icon' => 'compass', 'also' => ['bu.groups.*']],
            ['label' => __('People'), 'route' => 'bu.people', 'icon' => 'users', 'also' => ['bu.profile']],
        ]);
    }

    /**
     * Notifications and messages: icons in the phone header, rail items on desktop.
     * Notifications still open the /app page until it moves into the shell.
     *
     * @return list<array{label: string, route: string, icon: string, active: bool, count: int, live: string}>
     */
    public static function secondary(): array
    {
        $items = [];

        if (Route::has('bu.notifications')) {
            $items[] = ['label' => __('Notifications'), 'route' => 'bu.notifications', 'icon' => 'bell', 'also' => [], 'count' => self::unreadNotifications(), 'live' => 'notifications'];
        } elseif (self::pageAvailable('filament.app.pages.notifications', Notifications::class)) {
            $items[] = ['label' => __('Notifications'), 'route' => 'filament.app.pages.notifications', 'icon' => 'bell', 'also' => [], 'count' => self::unreadNotifications(), 'live' => 'notifications'];
        }

        $items[] = ['label' => __('Messages'), 'route' => 'bu.messages', 'icon' => 'message', 'also' => ['bu.messages.*'], 'count' => self::unreadMessages(), 'live' => 'messages'];

        return self::resolve($items);
    }

    /**
     * Routes the shell already covers, so "More" does not offer them twice.
     *
     * @var list<string>
     */
    private const DIRECTORY_COVERED = [
        'filament.app.pages.home-feed',
        'filament.app.pages.member-search',
        'filament.app.pages.starter-groups',
        'filament.app.pages.entries',
        'filament.app.pages.notifications',
        'filament.app.pages.conversations',
        'filament.app.pages.edit-profile',
        'filament.app.pages.publications',
    ];

    /**
     * Friendlier names for the /app panel's navigation groups.
     *
     * @var array<string, string>
     */
    private const DIRECTORY_GROUPS = [
        'Discover' => 'Discover',
        'Communicate' => 'Connect',
        'Create' => 'Create',
        'Workspace' => 'Insights',
        'Moderation' => 'Safety',
        'Settings' => 'Settings',
        'Account & Team' => 'Account',
    ];

    /**
     * Everything else the /app panel offers this member, in the panel's own groups. It reads the
     * panel's navigation, so a module page appears here as soon as its module is enabled, and only
     * when the member can open it.
     *
     * @return list<array{label: string, items: list<array{label: string, url: string, icon: mixed, active: bool}>}>
     */
    public static function directory(): array
    {
        if (! auth()->check()) {
            return [];
        }

        try {
            $panel = Filament::getPanel('app');
        } catch (Throwable) {
            return self::help(url()->current());
        }

        $previous = Filament::getCurrentPanel();

        try {
            Filament::setCurrentPanel($panel);

            // The panel assigns its groups while booting, which a shell request never does.
            if (class_exists(PanelNavigation::class)) {
                app(PanelNavigation::class)->configure($panel);
            }

            $groups = $panel->getNavigation();
        } catch (Throwable) {
            return self::help(url()->current());
        } finally {
            Filament::setCurrentPanel($previous);
        }

        $covered = array_map(
            fn (string $route): string => route($route),
            array_values(array_filter(self::DIRECTORY_COVERED, fn (string $route): bool => Route::has($route))),
        );
        $current = url()->current();
        $directory = [];

        foreach ($groups as $group) {
            $items = [];

            foreach ($group->getItems() as $item) {
                foreach ([$item, ...$item->getChildItems()] as $entry) {
                    $url = $entry->getUrl();

                    if (blank($url) || in_array($url, $covered, true) || ! self::directoryAllows($url)) {
                        continue;
                    }

                    $items[] = [
                        'label' => (string) $entry->getLabel(),
                        'url' => $url,
                        'icon' => $entry->getIcon(),
                        'active' => $current === $url || str_starts_with($current, rtrim($url, '/').'/'),
                    ];
                }
            }

            if ($items !== []) {
                $label = (string) $group->getLabel();
                $directory[] = ['label' => __(self::DIRECTORY_GROUPS[$label] ?? ($label !== '' ? $label : 'More')), 'items' => $items];
            }
        }

        return [...self::personal(), ...$directory, ...self::help($current)];
    }

    /**
     * The community guidelines and support pages, always last in "More", then "Support BeU Social".
     *
     * @return list<array{label: string, items: list<array{label: string, url: string, icon: mixed, active: bool}>}>
     */
    private static function help(string $current): array
    {
        $items = [];

        foreach ([
            ['bu.safety.settings', __('Muted and blocked'), 'heroicon-o-no-symbol'],
            ['bu.guidelines', __('Our guidelines'), 'heroicon-o-book-open'],
            ['bu.support', __('Support and crisis help'), 'heroicon-o-lifebuoy'],
        ] as [$route, $label, $icon]) {
            if (Route::has($route)) {
                $url = route($route);
                $items[] = ['label' => $label, 'url' => $url, 'icon' => $icon, 'active' => $current === $url];
            }
        }

        // Last and quiet: a way to chip in, only when a donation link is set.
        if (Donations::enabled() && Route::has('bu.support-us')) {
            $url = route('bu.support-us');
            $items[] = ['label' => __('Support :brand', ['brand' => config('bu.brand.name')]), 'url' => $url, 'icon' => 'heroicon-o-heart', 'active' => $current === $url];
        }

        return $items === [] ? [] : [['label' => __('Help'), 'items' => $items]];
    }

    /**
     * The shell's own private pages: your invite link, kept notes, and your check-ins and reflections.
     *
     * @return list<array{label: string, items: list<array{label: string, url: string, icon: mixed, active: bool}>}>
     */
    private static function personal(): array
    {
        $pages = [
            ['bu.invite', __('Invite friends'), 'heroicon-o-user-plus'],
            ['bu.kind-words', __('Kind words'), 'heroicon-o-envelope-open'],
            ['bu.reflections', __('Check-ins and reflections'), 'heroicon-o-pencil-square'],
        ];
        $items = [];

        foreach ($pages as [$route, $label, $icon]) {
            if (Route::has($route)) {
                $items[] = ['label' => $label, 'url' => route($route), 'icon' => $icon, 'active' => request()->routeIs($route)];
            }
        }

        return $items === [] ? [] : [['label' => __('Just for you'), 'items' => $items]];
    }

    /** Checks a page makes in mount() rather than canAccess(), so the panel still lists it. */
    private static function directoryAllows(string $url): bool
    {
        if (Route::has('filament.app.pages.dashboard') && $url === route('filament.app.pages.dashboard')) {
            return Gate::allows('social-network.analytics.view', 'growth');
        }

        return true;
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

    /**
     * The counts the live badge refreshes, keyed like each item's `live` key.
     *
     * @return array<string, int>
     */
    public static function liveCounts(): array
    {
        return ['notifications' => self::unreadNotifications(), 'messages' => self::unreadMessages()];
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

    private static function unreadMessages(): int
    {
        if (! auth()->check()) {
            return 0;
        }

        try {
            return app(Inbox::class)->unreadCount(app(GetProfile::class)->forUser((int) auth()->id()));
        } catch (Throwable) {
            return 0;
        }
    }

    /** Edit profile (photo, name, handle, bio), inside the shell. */
    public static function settingsUrl(): ?string
    {
        return Route::has('bu.settings.profile') ? route('bu.settings.profile') : null;
    }

    /** Sign-in details, password, two-factor and sessions: Jetstream's profile page, inside the shell. */
    public static function accountUrl(): ?string
    {
        return Route::has('profile.show') ? route('profile.show') : null;
    }

    /** The member's own mute and block list. */
    public static function safetySettingsUrl(): ?string
    {
        return auth()->check() && Route::has('bu.safety.settings') ? route('bu.safety.settings') : null;
    }

    /**
     * The reports queue for moderators, with how many reports are waiting.
     *
     * @return array{url: string, open: int, urgent: int}|null
     */
    public static function reportsQueue(?Authenticatable $user): ?array
    {
        if ($user === null || ! Moderators::allows($user) || ! Route::has('bu.safety.reports')) {
            return null;
        }

        $open = Report::query()->where('state', 'open')->toBase()
            ->selectRaw('count(*) as open_count, sum(case when priority = ? then 1 else 0 end) as urgent_count', ['urgent'])
            ->first();

        return [
            'url' => route('bu.safety.reports'),
            'open' => (int) ($open->open_count ?? 0),
            'urgent' => (int) ($open->urgent_count ?? 0),
        ];
    }

    /** The signed-in member's photo as the shell shows it everywhere else, or null for initials. */
    public static function ownAvatarUrl(): ?string
    {
        if (! auth()->check()) {
            return null;
        }

        try {
            return Avatar::url(app(GetProfile::class)->forUser((int) auth()->id()), auth()->user());
        } catch (Throwable) {
            return null;
        }
    }

    public static function ownProfileUrl(): ?string
    {
        if (! auth()->check() || ! Route::has('bu.profile')) {
            return null;
        }

        try {
            return route('bu.profile', ['handle' => app(GetProfile::class)->forUser((int) auth()->id())->handle]);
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

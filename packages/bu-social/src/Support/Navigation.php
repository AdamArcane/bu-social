<?php

declare(strict_types=1);

namespace bu\Social\Support;

use App\Support\StarterGroupAccess;
use bu\Social\Donations\Donations;
use bu\Social\Messaging\Inbox;
use bu\Social\Promotions\Promotions;
use bu\Social\Safety\Moderators;
use bu\Social\Safety\Report;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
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
     * The groups the signed-in member has joined, for the desktop rail, alphabetical.
     *
     * @return Collection<int, Model>
     */
    public static function joinedGroups(): Collection
    {
        $viewer = app(GetProfile::class)->forUser((int) auth()->id());

        return StarterGroupAccess::groups()
            ->whereIn('id', StarterGroupAccess::memberships($viewer)->where('status', 'active')->select('community_id'))
            ->orderBy('name')->get(['id', 'slug', 'name', 'icon_path']);
    }

    /**
     * What "More" offers: the member's own private pages, then help, then the main site. Settings live in the account
     * menu, and the old /app panel's pages are not offered until they are built for members.
     *
     * @return list<array{label: string, items: list<array{label: string, url: string, icon: mixed, active: bool, external?: bool}>}>
     */
    public static function directory(): array
    {
        if (! auth()->check()) {
            return [];
        }

        return [...self::personal(), ...self::discover(), ...self::help(url()->current()), ...self::elsewhere()];
    }

    /**
     * "Discover", for phones where the Home sidebar card is not shown. Offered only while the
     * feature is switched on and at least one campaign is eligible.
     *
     * @return list<array{label: string, items: list<array{label: string, url: string, icon: mixed, active: bool}>}>
     */
    private static function discover(): array
    {
        if (Promotions::eligible()->isEmpty()) {
            return [];
        }

        return [['label' => __('Explore'), 'items' => [['label' => __('Discover'), 'url' => route('bu.discover'), 'icon' => 'heroicon-o-sparkles', 'active' => request()->routeIs('bu.discover')]]]];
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
     * The way back to the site this community belongs to, as in the footer, which phones do not
     * show. Blank config drops it.
     *
     * @return list<array{label: string, items: list<array{label: string, url: string, icon: mixed, active: bool, external: bool}>}>
     */
    private static function elsewhere(): array
    {
        $name = (string) config('bu.brand.parent.name');
        $url = (string) config('bu.brand.parent.url');

        if ($name === '' || $url === '') {
            return [];
        }

        return [['label' => __('Elsewhere'), 'items' => [['label' => __('Back to :site', ['site' => $name]), 'url' => $url, 'icon' => 'heroicon-o-arrow-top-right-on-square', 'active' => false, 'external' => true]]]];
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

    /** Settings: notifications, messages, privacy, muted and blocked, account and security. */
    public static function settingsHubUrl(): ?string
    {
        return Route::has('bu.settings') ? route('bu.settings') : null;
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

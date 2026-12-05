@auth
    @php
        $destinations = [
            ['Home', 'heroicon-o-home', 'filament.app.pages.home-feed', ['filament.app.pages.home-feed']],
            ['Groups', 'heroicon-o-user-group', 'filament.app.pages.starter-groups', ['filament.app.pages.starter-groups']],
            ['People', 'heroicon-o-magnifying-glass', 'filament.app.pages.member-search', ['filament.app.pages.member-search', 'filament.app.pages.member-profile']],
        ];

        if (Route::has('coven.home')) {
            array_splice($destinations, 1, 0, [['Feed', 'heroicon-o-pencil-square', 'coven.home', ['coven.home']]]);
        }

        if ($hasFollowingFeed) {
            array_splice($destinations, 1, 0, [['Following', 'heroicon-o-rectangle-stack', 'filament.app.pages.entries', ['filament.app.pages.entries']]]);
        }
    @endphp

    <nav class="coven-community-nav" aria-label="Community navigation">
        @foreach ($destinations as [$label, $icon, $destination, $activeRoutes])
            <a href="{{ route($destination) }}" @if(request()->routeIs(...$activeRoutes)) aria-current="page" @endif>
                <x-filament::icon :icon="$icon" aria-hidden="true" />
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
@endauth

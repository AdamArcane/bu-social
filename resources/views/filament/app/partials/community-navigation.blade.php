@auth
    @php
        $destinations = [
            ['Home', 'heroicon-o-home', 'filament.app.pages.home-feed', ['filament.app.pages.home-feed']],
            ['Groups', 'heroicon-o-user-group', 'coven.groups', ['coven.groups', 'coven.groups.*']],
            ['People', 'heroicon-o-magnifying-glass', 'coven.people', ['coven.people', 'coven.profile']],
        ];

        if (Route::has('coven.home')) {
            array_splice($destinations, 1, 0, [['Feed', 'heroicon-o-pencil-square', 'coven.home', ['coven.home', 'coven.post']]]);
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

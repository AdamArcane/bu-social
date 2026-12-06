@auth
    {{-- The same three places as the Coven shell, so every member page offers one navigation. --}}
    <nav class="coven-community-nav" aria-label="Primary">
        @foreach (\Coven\Social\Support\Navigation::primary() as $item)
            <a href="{{ route($item['route']) }}">
                <x-coven::icon :name="$item['icon']" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endauth

@auth
    {{-- The same three places as the bu shell, so every member page offers one navigation. --}}
    <nav class="bu-community-nav" aria-label="Primary">
        @foreach (\bu\Social\Support\Navigation::primary() as $item)
            <a href="{{ route($item['route']) }}">
                <x-bu::icon :name="$item['icon']" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endauth

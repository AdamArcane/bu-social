@php
    use bu\Social\Support\Navigation;
    $nav = Navigation::primary();
    $more = Navigation::secondary();
    $directory = Navigation::directory();
    $directoryActive = collect($directory)->flatMap(fn ($group) => $group['items'])->contains('active', true);
    $brand = config('bu.brand.name');
    $live = app(\bu\Social\Live\ClientConfig::class)->for(auth()->user());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('bu::partials.color-scheme')
    @include('bu::partials.analytics')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($live)
        <meta name="bu-live" content="{{ json_encode($live, JSON_UNESCAPED_SLASHES) }}">
    @endif
    <title>{{ isset($title) ? $title.' · '.$brand : $brand }}</title>
    <link rel="icon" type="image/png" href="{{ asset(config('bu.brand.mark')) }}">
    <link rel="apple-touch-icon" href="{{ asset(config('bu.brand.touch_icon')) }}">
    @include('bu::partials.pwa')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=fraunces:400,500,600|instrument-sans:400,500,600&display=swap">
    @vite(['packages/bu-social/resources/css/bu.css', 'packages/bu-social/resources/js/bu.js'])
</head>
<body class="min-h-full bg-canvas font-sans text-ink antialiased">
    <a href="#main" class="sr-only z-50 rounded-full bg-action px-4 py-2 text-sm text-on-ink focus:not-sr-only focus:fixed focus:top-3 focus:left-3">{{ __('Skip to content') }}</a>

    {{-- Phones and tablets: slim top bar. --}}
    <header class="pt-safe sticky top-0 z-30 border-b border-line/70 bg-canvas/85 backdrop-blur-md lg:hidden">
        <div class="mx-auto flex h-14 max-w-[600px] items-center justify-between px-4">
            <x-bu::brand />
            <div class="flex items-center gap-1">
                @foreach ($more as $item)
                    <a href="{{ route($item['route']) }}"
                       @if ($item['active']) aria-current="page" @endif
                       @class([
                           'relative inline-flex size-10 items-center justify-center rounded-full transition-colors duration-200',
                           'bg-surface text-ink shadow-soft' => $item['active'],
                           'text-ink-muted hover:bg-surface-sunken/70 hover:text-ink' => ! $item['active'],
                       ])>
                        <x-bu::icon :name="$item['icon']" class="size-[1.3rem]" />
                        <x-bu::live-count :live="$item['live']" :count="$item['count']" :label="$item['label']" variant="dot" />
                    </a>
                @endforeach
                <x-bu::account-menu placement="down" class="ml-1" />
            </div>
        </div>
    </header>

    <div class="mx-auto flex max-w-[1180px] justify-center gap-10 px-0 sm:px-6">
        {{-- Desktop: left rail. --}}
        <aside class="sticky top-0 hidden h-dvh w-60 shrink-0 flex-col py-7 lg:flex" aria-label="{{ __('Primary') }}">
            <x-bu::brand class="px-3" />

            <div class="mt-8">
                @livewire('bu::search', ['variant' => 'rail'])
            </div>

            <nav class="mt-6 flex flex-col gap-1">
                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}" wire:navigate
                       @if ($item['active']) aria-current="page" @endif
                       @class([
                           'group flex items-center gap-3.5 rounded-full px-4 py-2.5 text-[0.95rem] transition-colors duration-200',
                           'bg-surface font-medium text-ink shadow-soft' => $item['active'],
                           'text-ink-muted hover:bg-surface-sunken/70 hover:text-ink' => ! $item['active'],
                       ])>
                        <x-bu::icon :name="$item['icon']" @class(['size-5', 'text-calm-text' => $item['active']]) />
                        {{ $item['label'] }}
                    </a>
                @endforeach

                @if ($more !== [])
                    <span class="mx-4 my-2 h-px bg-line/80" aria-hidden="true"></span>
                    @foreach ($more as $item)
                        <a href="{{ route($item['route']) }}"
                           @if ($item['active']) aria-current="page" @endif
                           @class([
                               'group flex items-center gap-3.5 rounded-full px-4 py-2.5 text-[0.95rem] transition-colors duration-200',
                               'bg-surface font-medium text-ink shadow-soft' => $item['active'],
                               'text-ink-muted hover:bg-surface-sunken/70 hover:text-ink' => ! $item['active'],
                           ])>
                            <x-bu::icon :name="$item['icon']" @class(['size-5', 'text-calm-text' => $item['active']]) />
                            <span class="flex-1">{{ $item['label'] }}</span>
                            <x-bu::live-count :live="$item['live']" :count="$item['count']" :label="$item['label']" variant="pill" />
                        </a>
                    @endforeach
                @endif

                @if ($directory !== [])
                    <button type="button" x-data="{ sheetOpen: false }"
                            x-on:click="$dispatch('bu-more', { opener: $el })"
                            x-on:bu-more-state.window="sheetOpen = $event.detail.open"
                            aria-haspopup="dialog" x-bind:aria-expanded="sheetOpen"
                            @class([
                                'group flex items-center gap-3.5 rounded-full px-4 py-2.5 text-left text-[0.95rem] transition-colors duration-200',
                                'bg-surface font-medium text-ink shadow-soft' => $directoryActive,
                                'text-ink-muted hover:bg-surface-sunken/70 hover:text-ink' => ! $directoryActive,
                            ])>
                        <x-bu::icon name="grid" @class(['size-5', 'text-calm-text' => $directoryActive]) />
                        {{ __('More') }}
                    </button>
                @endif
            </nav>

            <x-bu::compose-trigger variant="rail" />

            <x-bu::account-menu placement="up" class="mt-auto" />
        </aside>

        <main id="main" tabindex="-1" class="w-full max-w-[600px] min-w-0 pb-28 lg:pb-16 focus:outline-none">
            {{ $slot }}
        </main>

        {{-- Wide screens: quiet companion column. --}}
        <aside class="sticky top-0 hidden h-dvh w-72 shrink-0 flex-col gap-4 overflow-y-auto py-7 xl:flex *:shrink-0" aria-label="{{ __('About this space') }}">
            {{ $aside ?? '' }}
        </aside>
    </div>

    {{-- Phones and tablets: bottom tab bar. --}}
    <nav class="pb-safe fixed inset-x-0 bottom-0 z-30 border-t border-line/70 bg-surface/90 backdrop-blur-md lg:hidden" aria-label="{{ __('Primary') }}">
        <div class="mx-auto flex h-16 max-w-[600px] items-stretch justify-around px-2">
            @foreach ($nav as $index => $item)
                @if ($index === intdiv(count($nav) + 1, 2))
                    <x-bu::compose-trigger variant="tab" />
                @endif
                <a href="{{ route($item['route']) }}" wire:navigate
                   @if ($item['active']) aria-current="page" @endif
                   @class([
                       'flex min-w-16 flex-col items-center justify-center gap-1 text-[0.7rem] transition-colors duration-200',
                       'font-medium text-ink' => $item['active'],
                       'text-ink-faint hover:text-ink' => ! $item['active'],
                   ])>
                    <x-bu::icon :name="$item['icon']" @class(['size-[1.35rem]', 'text-calm-text' => $item['active']]) />
                    {{ $item['label'] }}
                </a>
            @endforeach
            @if (count($nav) < 2)
                <x-bu::compose-trigger variant="tab" />
            @endif
            @if ($directory !== [])
                <button type="button" x-data="{ sheetOpen: false }"
                        x-on:click="$dispatch('bu-more', { opener: $el })"
                        x-on:bu-more-state.window="sheetOpen = $event.detail.open"
                        aria-haspopup="dialog" x-bind:aria-expanded="sheetOpen"
                        class="group flex min-w-16 flex-col items-center justify-center gap-1 text-[0.7rem] transition-colors duration-200"
                        x-bind:class="sheetOpen || {{ $directoryActive ? 'true' : 'false' }} ? 'font-medium text-ink' : 'text-ink-faint hover:text-ink'">
                    <x-bu::icon name="grid" class="size-[1.35rem] transition-colors duration-200" x-bind:class="(sheetOpen || {{ $directoryActive ? 'true' : 'false' }}) && 'text-calm-text'" />
                    {{ __('More') }}
                </button>
            @endif
        </div>
    </nav>
    @if ($directory !== [])
        <x-bu::more-menu :groups="$directory" />
    @endif
    <x-bu::about />
    @auth
        @livewire('bu::safety-sheet')
    @endauth
</body>
</html>

@php
    use bu\Social\Support\Navigation;
    $nav = Navigation::primary();
    $more = Navigation::secondary();
    $directory = Navigation::directory();
    $directoryActive = collect($directory)->flatMap(fn ($group) => $group['items'])->contains('active', true);
    $brand = config('bu.brand.name');
    $joinedGroups = Navigation::joinedGroups();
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

    {{-- Desktop: one bar across the top. Logo, search, then the member's own places. --}}
    <header class="sticky top-0 z-30 hidden h-16 border-b border-line/70 bg-canvas/85 backdrop-blur-md lg:block">
        <div class="mx-auto grid h-full max-w-[1180px] grid-cols-[1fr_minmax(0,26rem)_1fr] items-center gap-6 px-6">
            <x-bu::brand class="justify-self-start" />

            @livewire('bu::search', ['variant' => 'rail'])

            <div class="flex items-center justify-end gap-1">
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
                @if ($directory !== [])
                    <button type="button" x-data="{ sheetOpen: false }"
                            x-on:click="$dispatch('bu-more', { opener: $el })"
                            x-on:bu-more-state.window="sheetOpen = $event.detail.open"
                            aria-haspopup="dialog" x-bind:aria-expanded="sheetOpen"
                            @class([
                                'relative inline-flex size-10 items-center justify-center rounded-full transition-colors duration-200',
                                'bg-surface text-ink shadow-soft' => $directoryActive,
                                'text-ink-muted hover:bg-surface-sunken/70 hover:text-ink' => ! $directoryActive,
                            ])>
                        <x-bu::icon name="grid" class="size-[1.3rem]" />
                        <span class="sr-only">{{ __('More') }}</span>
                    </button>
                @endif
                <x-bu::account-menu placement="down" class="ml-1" />
            </div>
        </div>
    </header>

    <div class="mx-auto flex max-w-[1180px] justify-center gap-10 px-0 sm:px-6">
        {{-- Desktop: left rail. --}}
        <aside class="sticky top-16 hidden h-[calc(100dvh-4rem)] w-60 shrink-0 flex-col py-6 lg:flex" aria-label="{{ __('Primary') }}">
            <nav class="flex flex-col gap-1">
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
            </nav>

            <x-bu::compose-trigger variant="rail" />

            <section class="mt-8 flex min-h-0 flex-1 flex-col" aria-labelledby="your-groups-heading">
                <h2 id="your-groups-heading" class="px-4 text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('Your groups') }}</h2>
                @if ($joinedGroups->isEmpty())
                    <p class="mt-2 px-4 text-sm leading-relaxed text-ink-muted">{{ __('Join a group and its discussions will show up in your feed.') }}</p>
                @else
                    <ul class="mt-2 min-h-0 space-y-0.5 overflow-y-auto overscroll-contain">
                        @foreach ($joinedGroups as $joined)
                            @php($style = \bu\Social\Support\GroupStyle::for($joined->slug, $joined->icon_path))
                            <li>
                                <a href="{{ route('bu.groups.show', ['group' => $joined->slug]) }}" wire:navigate
                                   @if (request()->route('group') === $joined->slug) aria-current="page" @endif
                                   class="flex items-center gap-3 rounded-full px-4 py-1.5 text-sm text-ink-muted transition-colors duration-200 hover:bg-surface-sunken/70 hover:text-ink aria-[current=page]:bg-surface aria-[current=page]:font-medium aria-[current=page]:text-ink">
                                    <x-bu::group-tile :style="$style" glyph="size-3.5" class="size-7 rounded-full" />
                                    <span class="truncate">{{ $joined->name }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ route('bu.groups') }}" wire:navigate class="mt-3 inline-flex shrink-0 items-center gap-1.5 px-4 text-sm font-medium text-calm-text hover:underline hover:underline-offset-4">
                    {{ __('Find a group') }} <span aria-hidden="true">&rarr;</span>
                </a>
            </section>
        </aside>

        <main id="main" tabindex="-1" class="w-full max-w-[600px] min-w-0 pb-28 lg:pb-16 focus:outline-none">
            {{ $slot }}
        </main>

        {{-- Wide screens: quiet companion column. --}}
        <aside class="sticky top-16 hidden h-[calc(100dvh-4rem)] w-72 shrink-0 flex-col gap-4 overflow-y-auto py-6 xl:flex *:shrink-0" aria-label="{{ __('About this space') }}">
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

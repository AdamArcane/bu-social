@php
    $brand = config('bu.brand.name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('bu::partials.color-scheme')
    @include('bu::partials.analytics')
    <title>{{ isset($title) ? $title.' · '.$brand : $brand }}</title>
    {{-- Only pages meant to be found in search pass a description. --}}
    @isset($description)
        @include('bu::partials.meta', ['pageTitle' => $title, 'pageDescription' => $description])
    @endisset
    <link rel="icon" type="image/png" href="{{ asset(config('bu.brand.mark')) }}">
    <link rel="apple-touch-icon" href="{{ asset(config('bu.brand.touch_icon')) }}">
    @include('bu::partials.pwa')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=fraunces:400,500,600|instrument-sans:400,500,600&display=swap">
    @vite('packages/bu-social/resources/css/bu.css')
</head>
{{--
    A quiet, single-column page. The welcome flow and the like have no navigation. Public pages
    pass `site`: visitors get the site's navigation, members a way back and the main site link.
--}}
@php($site ??= false)
<body class="min-h-full bg-canvas font-sans text-ink antialiased">
    <a href="#main" class="sr-only z-50 rounded-full bg-action px-4 py-2 text-sm text-on-ink focus:not-sr-only focus:fixed focus:top-3 focus:left-3">{{ __('Skip to content') }}</a>

    <div class="relative isolate">
        {{-- A soft wash of pink and gold that fades out well before the content. --}}
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-72 overflow-hidden" aria-hidden="true">
            <div class="absolute -top-32 -left-24 size-[26rem] rounded-full bg-calm-soft opacity-80 blur-3xl"></div>
            <div class="absolute -top-40 right-[-6rem] size-[24rem] rounded-full bg-warm-soft opacity-70 blur-3xl"></div>
            <div class="absolute inset-0 bg-gradient-to-b from-transparent via-canvas/40 to-canvas"></div>
        </div>

        @if ($site && auth()->guest())
            <x-bu::site-header />
        @else
            <header class="pt-safe mx-auto flex h-16 max-w-2xl items-center justify-between px-5 sm:h-20 sm:px-6">
                <span class="inline-flex items-center gap-2.5">
                    <x-bu::mark />
                    <span class="font-display text-[1.35rem] leading-none font-medium tracking-[-0.01em] text-ink">{{ $brand }}</span>
                </span>
                @if ($site)
                    <a href="{{ route('bu.home') }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm text-ink-muted transition-colors hover:bg-surface/70 hover:text-ink">
                        <x-bu::icon name="arrow-left" class="size-4" /> {{ __('Back to :brand', ['brand' => $brand]) }}
                    </a>
                @else
                    {{ $headerAction ?? '' }}
                @endif
            </header>
        @endif

        <main id="main" tabindex="-1" class="mx-auto w-full max-w-2xl px-4 pt-6 pb-16 focus:outline-none sm:px-6 sm:pt-10">
            {{ $slot }}

            @if ($site)
                <x-bu::main-site-link class="mt-14 border-t border-line px-0 pt-6" />
            @endif
        </main>
    </div>
</body>
</html>

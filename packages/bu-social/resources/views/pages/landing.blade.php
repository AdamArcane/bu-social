{{--
    The public front door at /. Signed-in members never see it: the route sends them on to their Home.
    Phone first, light by default with the same dark side and theme choice as the rest of the site.
    Every claim here describes something that exists today; keep it that way.
--}}
@php
    $brand = (string) config('bu.brand.name');
    $tagline = (string) config('bu.brand.tagline');
    $parentName = (string) config('bu.brand.parent.name');
    $parentUrl = (string) config('bu.brand.parent.url');
    $donations = \bu\Social\Donations\Donations::enabled();
    // "BU means *be you.*": the starred words take the accent. Blank when the brand has no story to tell.
    $meaning = preg_replace('/\*(.+?)\*/u', '<em class="font-normal text-calm-text">$1</em>', e((string) config('bu.brand.meaning')));

    $principles = [
        [
            'icon' => 'arrow-down',
            'title' => __('In the order it was shared'),
            'body' => __('Your Home shows the people you follow and the groups you are in, newest first. No feed is tuned to keep you scrolling.'),
        ],
        [
            'icon' => 'hand-heart',
            'title' => __('Nothing to compete for'),
            'body' => __('Nobody gets ranked and nothing can be boosted. Encouragement here is for its own sake.'),
        ],
        [
            'icon' => 'lock',
            'title' => __('No ads, no selling your data'),
            'body' => $donations
                ? __(':brand is free for everyone. It runs on small gifts from members who can spare a little.', ['brand' => $brand])
                : __(':brand is free for everyone, with nothing behind a paywall.', ['brand' => $brand]),
        ],
    ];

    $features = [
        [
            'icon' => 'users', 'tint' => 'bg-calm-soft text-calm-text',
            'title' => __('Groups for everyday life'),
            'body' => __('Small wins, works in progress, late-night talk and more. Join the ones that feel like you.'),
        ],
        [
            'icon' => 'pen', 'tint' => 'bg-warm-soft text-warm-text',
            'title' => __('You choose who sees each post'),
            'body' => __('Share words or photos with your Circle, your Friends, Friends of friends, or everyone.'),
        ],
        [
            'icon' => 'ear', 'tint' => 'bg-calm-soft text-calm-text',
            'title' => __('Say what you need'),
            'body' => __('Mark a post as wanting a listening ear, advice, or a celebration. Send someone a quiet “Thinking of you” or a few kind words.'),
        ],
        [
            'icon' => 'message', 'tint' => 'bg-warm-soft text-warm-text',
            'title' => __('Messages without pressure'),
            'body' => __('One-to-one conversations with no read receipts or typing dots. You decide who can message you and who has to ask first.'),
        ],
        [
            'icon' => 'sprout', 'tint' => 'bg-calm-soft text-calm-text',
            'title' => __('A little room for you'),
            'body' => __('A private check-in on how you are doing, and weekend reflections if you want them. They stay yours unless you choose to share.'),
        ],
        [
            'icon' => 'shield', 'tint' => 'bg-warm-soft text-warm-text',
            'title' => __('Looked after by people'),
            'body' => __('Clear community guidelines, plus report, mute and block. Reports are read by a person, not scored by software.'),
        ],
    ];

    $starterGroups = collect(['the-front-porch' => 'home', 'small-wins' => 'sparkles', 'work-in-progress' => 'sprout'])
        ->map(fn (string $icon, string $slug) => ['icon' => $icon] + (array) config("starter-groups.{$slug}"))
        ->filter(fn (array $group) => filled($group['name'] ?? null));

    // Structured data: who runs the site, and what it is called. No SearchAction: search is members only.
    $home = \bu\Social\Support\PublicPages::url('/');
    $about = ['name' => $brand, 'url' => $home, 'description' => (string) config('bu.brand.description')];
    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => $home.'#organization', 'logo' => asset((string) config('bu.brand.logo'))] + $about,
            ['@type' => 'WebSite', '@id' => $home.'#website', 'publisher' => ['@id' => $home.'#organization']] + $about,
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('bu::partials.color-scheme')
    @include('bu::partials.analytics')
    @include('bu::partials.analytics-recorder')
    <title>{{ collect([$brand, $tagline])->filter()->implode(' · ') }}</title>
    @include('bu::partials.meta')
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
    <link rel="icon" type="image/png" href="{{ asset(config('bu.brand.mark')) }}">
    <link rel="apple-touch-icon" href="{{ asset(config('bu.brand.touch_icon')) }}">
    @include('bu::partials.pwa')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=fraunces:400,400i,500,600|instrument-sans:400,500,600&display=swap">
    <link rel="preload" as="image" href="{{ asset('images/bu-lighthouse.webp') }}" fetchpriority="high">
    @vite('packages/bu-social/resources/css/bu.css')
</head>
<body class="min-h-full bg-canvas font-sans text-ink antialiased">
    <a href="#main" class="sr-only z-50 rounded-full bg-action px-4 py-2 text-sm text-on-ink focus:not-sr-only focus:fixed focus:top-3 focus:left-3">{{ __('Skip to content') }}</a>

    <div class="relative isolate overflow-x-clip">
        {{-- The same soft wash of pink and gold as the quiet pages, fading out well before the content. --}}
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[34rem] overflow-hidden" aria-hidden="true">
            <div class="absolute -top-40 -left-32 size-[30rem] rounded-full bg-calm-soft opacity-80 blur-3xl"></div>
            <div class="absolute -top-48 right-[-8rem] size-[28rem] rounded-full bg-warm-soft opacity-70 blur-3xl"></div>
            <div class="absolute inset-0 bg-gradient-to-b from-transparent via-canvas/40 to-canvas"></div>
        </div>

        <header class="pt-safe mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-5 sm:h-20 sm:px-8">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 rounded-full focus-visible:outline-offset-4" aria-label="{{ __(':brand home', ['brand' => $brand]) }}">
                <x-bu::mark />
                <span class="font-display text-[1.35rem] leading-none font-medium tracking-[-0.01em] text-ink">{{ $brand }}</span>
            </a>
            <nav class="flex items-center gap-1.5" aria-label="{{ __('Account') }}">
                <button type="button" onclick="window.buSetTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark')"
                        class="inline-flex size-11 items-center justify-center rounded-full text-ink-muted transition-colors duration-200 hover:bg-surface/70 hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-calm-text"
                        aria-label="{{ __('Switch between light and dark') }}">
                    <x-bu::icon name="moon" class="size-5 dark:hidden" />
                    <x-bu::icon name="sun" class="hidden size-5 dark:block" />
                </button>
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="cs-btn cs-btn--ghost">{{ __('Log in') }}</a>
                @endif
            </nav>
        </header>

        <main id="main" tabindex="-1" class="focus:outline-none">
            {{-- Hero --}}
            <section class="mx-auto grid max-w-6xl gap-8 px-5 pt-2 pb-14 sm:px-8 sm:pt-6 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:items-center lg:gap-16 lg:pt-10 lg:pb-24" aria-labelledby="landing-title">
                <div class="animate-settle">
                    @if ($tagline !== '')
                        <p class="flex items-center gap-3 font-display text-[1.15rem] leading-tight italic text-calm-text sm:text-[1.3rem]" data-tagline>
                            <span class="h-0.5 w-8 rounded-full bg-bu-pink" aria-hidden="true"></span>{{ $tagline }}
                        </p>
                    @endif
                    <h1 id="landing-title" class="mt-4 max-w-[13ch] font-display text-[2.75rem] leading-[1.02] font-medium tracking-[-0.03em] text-balance text-ink sm:text-[3.75rem] lg:text-[4.5rem]">
                        {{ __('You don’t have to fit in to') }} <em class="font-normal text-calm-text">{{ __('belong.') }}</em>
                    </h1>
                    <p class="mt-5 max-w-[36ch] text-[1.075rem] leading-relaxed text-ink-muted sm:text-[1.15rem]">
                        {{ __(':brand is a calmer kind of social space, for real conversation and people cheering each other on. Come as you are, and join in at your own pace.', ['brand' => $brand]) }}
                    </p>
                    <div class="mt-7 flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="cs-btn cs-btn--primary min-h-12 px-6 text-[0.95rem]">
                                {{ __('Join :brand', ['brand' => $brand]) }} <x-bu::icon name="arrow-right" class="size-4" />
                            </a>
                        @endif
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="cs-btn cs-btn--ghost min-h-12 px-6 text-[0.95rem]">{{ __('I already have an account') }}</a>
                        @endif
                    </div>
                    <p class="mt-4 text-sm text-ink-faint">{{ __('Free to join. No ads.') }}</p>
                </div>

                <div class="relative order-first lg:order-none" aria-hidden="true">
                    <div class="overflow-hidden rounded-[1.25rem] bg-bu-ink shadow-lift ring-1 ring-line/60 lg:rounded-[1.75rem]">
                        <img src="{{ asset('images/bu-lighthouse.webp') }}" alt="" width="555" height="831" decoding="async" fetchpriority="high"
                             class="h-[clamp(11rem,30svh,15rem)] w-full object-cover object-[center_30%] sm:h-80 lg:aspect-[4/5] lg:h-auto">
                    </div>
                    <span class="absolute -bottom-3 left-6 hidden h-1 w-20 rounded-full bg-bu-pink lg:block"></span>
                </div>
            </section>

            {{-- What it is --}}
            <section class="border-y border-line/70 bg-surface/60" aria-labelledby="about-title">
                <div class="mx-auto max-w-6xl px-5 py-14 sm:px-8 sm:py-20">
                    <div class="max-w-2xl">
                        <p class="text-sm font-medium text-calm-text">{{ $meaning !== '' ? __('Why it is called :brand', ['brand' => $brand]) : __('About') }}</p>
                        <h2 id="about-title" class="mt-2 font-display text-[2rem] leading-[1.1] font-medium tracking-[-0.02em] text-ink sm:text-[2.6rem]">
                            @if ($meaning !== '')
                                {!! $meaning !!}
                            @else
                                {{ __('What :brand is', ['brand' => $brand]) }}
                            @endif
                        </h2>
                        <p class="mt-4 text-[1.05rem] leading-relaxed text-ink-muted">
                            @if ($parentName !== '' && $parentUrl !== '')
                                {!! __(':brand is the community of :parent. It is built for belonging rather than attention: honest conversation, room for the hard days as well as the good ones, and people who show up for each other.', [
                                    'brand' => e($brand),
                                    'parent' => '<a href="'.e($parentUrl).'" class="font-medium text-calm-text underline decoration-calm-text/35 underline-offset-[0.2em] transition-colors hover:decoration-calm-text" rel="noopener">'.e($parentName).'</a>',
                                ]) !!}
                            @else
                                {{ __(':brand is built for belonging rather than attention: honest conversation, room for the hard days as well as the good ones, and people who show up for each other.', ['brand' => $brand]) }}
                            @endif
                        </p>
                    </div>

                    <ul class="mt-10 grid gap-6 sm:grid-cols-3 sm:gap-8">
                        @foreach ($principles as $principle)
                            <li class="border-t border-line pt-5">
                                <x-bu::icon :name="$principle['icon']" class="size-5 text-calm-text" />
                                <h3 class="mt-3 font-display text-lg leading-snug font-medium text-ink">{{ $principle['title'] }}</h3>
                                <p class="mt-1.5 text-[0.95rem] leading-relaxed text-ink-muted">{{ $principle['body'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            {{-- What you can do --}}
            <section class="mx-auto max-w-6xl px-5 py-14 sm:px-8 sm:py-20" aria-labelledby="features-title">
                <div class="max-w-2xl">
                    <p class="text-sm font-medium text-calm-text">{{ __('Inside') }}</p>
                    <h2 id="features-title" class="mt-2 font-display text-[2rem] leading-[1.1] font-medium tracking-[-0.02em] text-ink sm:text-[2.6rem]">{{ __('What you can do here') }}</h2>
                </div>

                <ul class="mt-8 grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">
                    @foreach ($features as $feature)
                        <li class="rounded-card border border-line bg-surface p-5 shadow-soft sm:p-6">
                            <span class="inline-flex size-10 items-center justify-center rounded-2xl {{ $feature['tint'] }}">
                                <x-bu::icon :name="$feature['icon']" class="size-5" />
                            </span>
                            <h3 class="mt-4 font-display text-[1.2rem] leading-snug font-medium text-ink">{{ $feature['title'] }}</h3>
                            <p class="mt-1.5 text-[0.95rem] leading-relaxed text-ink-muted">{{ $feature['body'] }}</p>
                        </li>
                    @endforeach
                </ul>

                @if ($starterGroups->isNotEmpty())
                    <div class="mt-14">
                        <h3 class="font-display text-xl font-medium text-ink">{{ __('A few groups to start in') }}</h3>
                        <ul class="mt-4 divide-y divide-line overflow-hidden rounded-card border border-line bg-surface shadow-soft">
                            @foreach ($starterGroups as $group)
                                <li class="flex gap-4 p-5">
                                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-sunken text-ink-muted">
                                        <x-bu::icon :name="$group['icon']" class="size-5" />
                                    </span>
                                    <span>
                                        <span class="block font-medium text-ink">{{ $group['name'] }}</span>
                                        <span class="mt-0.5 block text-[0.95rem] leading-relaxed text-ink-muted">{{ $group['description'] ?? '' }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>

            {{-- Closing invitation: the plum panel reads the same in light and dark. --}}
            <section class="mx-auto max-w-6xl px-5 pb-14 sm:px-8 sm:pb-20" aria-labelledby="join-title">
                <div class="relative isolate overflow-hidden rounded-[1.5rem] bg-bu-plum px-6 py-10 text-bu-cream sm:px-12 sm:py-14 dark:ring-1 dark:ring-line">
                    <div class="pointer-events-none absolute -right-20 -bottom-24 -z-10 size-72 rounded-full bg-bu-pink/25 blur-3xl" aria-hidden="true"></div>
                    <h2 id="join-title" class="font-display text-[2rem] leading-[1.1] font-medium tracking-[-0.02em] sm:text-[2.5rem]">
                        {{ __('Come as you are.') }}
                    </h2>
                    <p class="mt-3 max-w-[40ch] text-[1.05rem] leading-relaxed text-bu-cream/85">
                        {{ __('Joining is free. Look around first, and post when you are ready.') }}
                    </p>
                    <div class="mt-7 flex flex-col gap-2.5 sm:flex-row">
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="cs-btn cs-btn--primary min-h-12 px-6 text-[0.95rem] focus-visible:outline-bu-cream">{{ __('Create your account') }}</a>
                        @endif
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="cs-btn min-h-12 border-bu-cream/30 px-6 text-[0.95rem] text-bu-cream hover:bg-bu-cream/10 focus-visible:outline-bu-cream">{{ __('Log in') }}</a>
                        @endif
                    </div>
                </div>
            </section>
        </main>

        <footer class="pb-safe border-t border-line/70">
            <div class="mx-auto flex max-w-6xl flex-col gap-5 px-5 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                <div class="flex items-center gap-2.5">
                    <x-bu::mark class="size-7" />
                    <p class="text-sm text-ink-muted">
                        <span class="font-medium text-ink">{{ $brand }}</span>
                        @if ($tagline !== '')
                            <span aria-hidden="true">·</span> {{ $tagline }}
                        @endif
                    </p>
                </div>
                <x-bu::help-links class="px-0" />
            </div>
        </footer>
    </div>
</body>
</html>

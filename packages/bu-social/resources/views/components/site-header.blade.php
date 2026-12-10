{{--
    The public site's navigation, for visitors who are not signed in. Wide screens show the main
    pages in the bar; the menu button holds everything else, and on smaller screens the main pages
    too. The menu is a native popover, so it opens, closes and takes Escape without any script.
--}}
@php
    $brand = (string) config('bu.brand.name');

    $main = [
        'bu.about' => __('Our story'),
        'bu.how-it-works' => __('How it works'),
        'bu.guidelines' => __('Guidelines'),
        'bu.updates' => __('Updates'),
        'bu.contact' => __('Contact'),
    ];

    $more = [
        'bu.accessibility' => __('Accessibility'),
        'bu.support' => __('Support and crisis help'),
        'bu.terms' => __('Terms'),
        'bu.privacy-policy' => __('Privacy Policy'),
        'bu.child-safety' => __('Child safety'),
    ] + (\bu\Social\Donations\Donations::enabled() ? ['bu.support-us' => __('Keep :brand running', ['brand' => $brand])] : []);

    $icon = 'inline-flex size-11 shrink-0 items-center justify-center rounded-full text-ink-muted transition-colors duration-200 hover:bg-surface/70 hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-calm-text';
    $item = 'flex min-h-11 items-center rounded-xl px-3 text-[0.95rem] text-ink transition-colors hover:bg-surface-sunken/70 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-calm-text aria-[current=page]:bg-calm-soft/60 aria-[current=page]:font-medium';
@endphp
<header class="pt-safe sticky top-0 z-40 border-b border-line/60 bg-canvas/75 backdrop-blur-md">
    <div class="mx-auto flex h-16 max-w-6xl items-center gap-1.5 px-4 sm:px-8">
        <a href="{{ url('/') }}" class="mr-auto inline-flex shrink-0 items-center gap-2.5 rounded-full focus-visible:outline-offset-4 lg:mr-6" aria-label="{{ __(':brand home', ['brand' => $brand]) }}">
            <x-bu::mark />
            <span class="font-display text-[1.35rem] leading-none font-medium tracking-[-0.01em] text-ink">{{ $brand }}</span>
        </a>

        <nav class="mr-auto hidden items-center gap-0.5 lg:flex" aria-label="{{ __('Main') }}">
            @foreach ($main as $route => $label)
                <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
                   class="rounded-full px-3 py-2 text-sm text-ink-muted transition-colors duration-200 hover:bg-surface/70 hover:text-ink focus-visible:outline-2 focus-visible:outline-calm-text aria-[current=page]:bg-surface aria-[current=page]:font-medium aria-[current=page]:text-ink aria-[current=page]:shadow-soft">{{ $label }}</a>
            @endforeach
        </nav>

        <button type="button" onclick="window.buSetTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark')"
                class="{{ $icon }} max-sm:hidden" aria-label="{{ __('Switch between light and dark') }}">
            <x-bu::icon name="moon" class="size-5 dark:hidden" />
            <x-bu::icon name="sun" class="hidden size-5 dark:block" />
        </button>
        <a href="{{ route('login') }}" class="cs-btn cs-btn--ghost shrink-0 max-sm:px-3.5">{{ __('Log in') }}</a>
        <a href="{{ route('register') }}" class="cs-btn cs-btn--primary shrink-0 max-sm:hidden">{{ __('Join') }}</a>
        <button type="button" popovertarget="site-menu" class="{{ $icon }}">
            <x-bu::icon name="menu" class="size-[1.35rem]" />
            <span class="sr-only">{{ __('Menu') }}</span>
        </button>
    </div>

    <div id="site-menu" popover
         class="fixed inset-auto top-[calc(env(safe-area-inset-top)+4.25rem)] right-3 left-3 m-0 w-auto max-h-[calc(100dvh-env(safe-area-inset-top)-5rem)] overflow-y-auto overscroll-contain rounded-card border border-line bg-surface p-2 text-ink shadow-lift transition-[opacity,translate] duration-200 ease-[var(--ease-calm)] motion-reduce:transition-none sm:left-auto sm:w-72 sm:right-8 xl:right-[calc((100vw-72rem)/2+2rem)] starting:open:-translate-y-1 starting:open:opacity-0">
        <nav aria-label="{{ __('Menu') }}">
            <ul class="space-y-0.5 lg:hidden">
                @foreach ($main as $route => $label)
                    <li><a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif class="{{ $item }}">{{ $label }}</a></li>
                @endforeach
            </ul>
            <div class="mx-3 my-2 h-px bg-line lg:hidden" aria-hidden="true"></div>
            <ul class="space-y-0.5">
                @foreach ($more as $route => $label)
                    <li><a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif class="{{ $item }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="mt-2 flex items-center gap-2 border-t border-line px-1 pt-3 pb-1 sm:hidden">
            <a href="{{ route('register') }}" class="cs-btn cs-btn--primary min-h-11 flex-1">{{ __('Join :brand', ['brand' => $brand]) }}</a>
            <button type="button" onclick="window.buSetTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark')"
                    class="{{ $icon }}" aria-label="{{ __('Switch between light and dark') }}">
                <x-bu::icon name="moon" class="size-5 dark:hidden" />
                <x-bu::icon name="sun" class="hidden size-5 dark:block" />
            </button>
        </div>
    </div>
</header>

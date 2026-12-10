@php
    use bu\Social\Releases\Releases;
    $releases = app(Releases::class);
    $current = $releases->current();
    $previous = $releases->previous();
    $brand = config('bu.brand.name');
    $parentName = config('bu.brand.parent.name');
    $parentUrl = config('bu.brand.parent.url');
@endphp
{{--
    "About": the app's name, version and links, then what changed in this version, with the
    earlier versions one tap away. Opened by any element dispatching `bu-about` with the element
    to give focus back to. Everything here is read from the VERSION file and the releases directory.
--}}
<div x-data="{
         open: false,
         older: false,
         opener: null,
         show(opener) { this.opener = opener ?? document.activeElement; this.older = false; this.open = true },
         hide() { this.open = false; this.$nextTick(() => this.opener?.focus()) },
         toggleOlder() {
             this.older = ! this.older;
             if (this.older) { this.$nextTick(() => this.$refs.older.scrollIntoView({ behavior: 'smooth', block: 'nearest' })) }
         },
     }"
     x-on:bu-about.window="show($event.detail?.opener)"
     x-on:keydown.escape.window="open && hide()">
    <div x-cloak x-show="open"
         class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6"
         role="dialog" aria-modal="true" aria-labelledby="bu-about-title">
        <div x-show="open"
             x-transition:enter="transition-opacity ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             x-on:click="hide()"
             class="absolute inset-0 bg-ink/40 backdrop-blur-[3px]" aria-hidden="true"></div>

        <div x-show="open" x-trap.inert.noscroll="open"
             x-transition:enter="transition ease-[var(--ease-calm)] duration-300" x-transition:enter-start="translate-y-8 opacity-0 sm:translate-y-2 sm:scale-[0.98]" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="translate-y-6 opacity-0 sm:translate-y-1"
             class="pb-safe relative flex max-h-[88dvh] w-full flex-col overflow-hidden rounded-t-[1.75rem] border border-line bg-surface shadow-lift sm:max-w-lg sm:rounded-card">
            <div class="mx-auto mt-2.5 h-1 w-10 shrink-0 rounded-full bg-line-strong/70 sm:hidden" aria-hidden="true"></div>

            <button type="button" x-on:click="hide()"
                    class="absolute top-3 right-3 z-10 inline-flex size-10 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink focus-visible:outline-2 focus-visible:outline-calm sm:top-5 sm:right-5">
                <x-bu::icon name="x" class="size-5" />
                <span class="sr-only">{{ __('Close') }}</span>
            </button>

            <div class="overflow-y-auto overscroll-contain px-6 pt-5 pb-7 sm:px-8 sm:pt-8">
                <div class="flex items-center gap-4 pr-10">
                    <span class="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl border border-line/70 bg-canvas">
                        <x-bu::mark class="size-9" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="bu-about-title" class="font-display text-2xl font-medium tracking-tight text-ink">{{ $brand }}</h2>
                        <p class="mt-0.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-sm text-ink-muted">
                            <span>{{ config('bu.brand.tagline') }}</span>
                            <span class="rounded-full border border-line bg-canvas px-2.5 py-0.5 text-xs font-medium tabular-nums text-ink-muted">v{{ $current->version }}</span>
                        </p>
                    </div>
                </div>

                <p class="mt-5 text-[0.95rem] leading-relaxed text-ink-muted">
                    {{ config('bu.brand.description') }}
                    @if ($parentName && $parentUrl)
                        {{ __('Part of') }} <a href="{{ $parentUrl }}" target="_blank" rel="noopener noreferrer" class="text-ink underline decoration-line-strong underline-offset-4 transition-colors hover:decoration-ink">{{ $parentName }}</a>.
                    @endif
                </p>

                <nav aria-label="{{ __('About links') }}" class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('bu.terms') }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-canvas px-3.5 py-1.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70 focus-visible:outline-2 focus-visible:outline-calm">
                        <x-bu::icon name="file-text" class="size-4 text-ink-muted" /> {{ __('Terms') }}
                    </a>
                    <a href="{{ route('bu.privacy-policy') }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-canvas px-3.5 py-1.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70 focus-visible:outline-2 focus-visible:outline-calm">
                        <x-bu::icon name="lock" class="size-4 text-ink-muted" /> {{ __('Privacy Policy') }}
                    </a>
                    <a href="{{ route('bu.contact') }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-canvas px-3.5 py-1.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70 focus-visible:outline-2 focus-visible:outline-calm">
                        <x-bu::icon name="mail" class="size-4 text-ink-muted" /> {{ __('Contact') }}
                    </a>
                    <a href="{{ route('bu.child-safety') }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-canvas px-3.5 py-1.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70 focus-visible:outline-2 focus-visible:outline-calm">
                        <x-bu::icon name="shield" class="size-4 text-ink-muted" /> {{ __('Child safety') }}
                    </a>
                </nav>

                <div class="my-6 h-px bg-line"></div>

                <section aria-labelledby="bu-about-current">
                    <p class="text-xs font-medium tracking-wide text-calm-text">{{ __('What’s new') }}</p>
                    <h3 id="bu-about-current" class="mt-1 font-display text-xl font-medium tracking-tight text-ink">{{ $current->title }}</h3>
                    <p class="mt-0.5 text-sm text-ink-faint"><span class="tabular-nums">v{{ $current->version }}</span> · <time datetime="{{ $current->date->toDateString() }}">{{ $current->date->translatedFormat('F j, Y') }}</time></p>
                    <x-bu::prose :text="$current->notes" class="mt-4 text-[0.95rem] leading-relaxed text-ink-muted [&_strong]:text-ink" />
                </section>

                @if ($previous->isNotEmpty())
                    <button type="button" x-on:click="toggleOlder()" x-bind:aria-expanded="older" aria-controls="bu-about-older"
                            class="mt-6 flex w-full items-center justify-between gap-3 rounded-2xl border border-line bg-canvas px-4 py-3 text-left text-sm font-medium text-ink transition-colors hover:bg-surface-sunken/70 focus-visible:outline-2 focus-visible:outline-calm">
                        <span x-text="older ? @js(__('Hide previous releases')) : @js(__('Previous releases'))">{{ __('Previous releases') }}</span>
                        <x-bu::icon name="chevron-down" class="size-4 text-ink-faint transition-transform duration-200" x-bind:class="older && 'rotate-180'" />
                    </button>

                    <div id="bu-about-older" x-ref="older" x-cloak x-show="older"
                         x-transition:enter="transition ease-[var(--ease-calm)] duration-300" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">
                        @foreach ($previous as $release)
                            <section aria-labelledby="bu-about-{{ $release->version }}" class="mt-6 border-t border-line pt-6">
                                <h3 id="bu-about-{{ $release->version }}" class="font-display text-lg font-medium tracking-tight text-ink">{{ $release->title }}</h3>
                                <p class="mt-0.5 text-sm text-ink-faint"><span class="tabular-nums">v{{ $release->version }}</span> · <time datetime="{{ $release->date->toDateString() }}">{{ $release->date->translatedFormat('F j, Y') }}</time></p>
                                <x-bu::prose :text="$release->notes" class="mt-3 text-[0.95rem] leading-relaxed text-ink-muted [&_strong]:text-ink" />
                            </section>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

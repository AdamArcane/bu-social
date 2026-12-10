@props(['groups' => []])
{{--
    "More": every other place the /app panel offers this member, grouped. A bottom sheet on
    phones and a centred panel on larger screens. Opened by any element dispatching `bu-more`.
--}}
<div x-data="{
         open: false,
         opener: null,
         show(opener) { this.opener = opener ?? document.activeElement; this.open = true },
         hide() { this.open = false; this.$nextTick(() => this.opener?.focus()) },
     }"
     x-init="$watch('open', value => $dispatch('bu-more-state', { open: value }))"
     x-on:bu-more.window="show($event.detail?.opener)"
     x-on:keydown.escape.window="open && hide()">
    <div x-cloak x-show="open"
         class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6"
         role="dialog" aria-modal="true" aria-labelledby="bu-more-title">
        <div x-show="open"
             x-transition:enter="transition-opacity ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             x-on:click="hide()"
             class="absolute inset-0 bg-ink/40 backdrop-blur-[3px]" aria-hidden="true"></div>

        <div x-show="open" x-trap.inert.noscroll="open"
             x-transition:enter="transition ease-[var(--ease-calm)] duration-300" x-transition:enter-start="translate-y-8 opacity-0 sm:translate-y-2 sm:scale-[0.98]" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="translate-y-6 opacity-0 sm:translate-y-1"
             class="pb-safe relative flex max-h-[88dvh] w-full flex-col overflow-hidden rounded-t-[1.75rem] border border-line bg-surface shadow-lift sm:max-w-2xl sm:rounded-card">
            <div class="mx-auto mt-2.5 h-1 w-10 shrink-0 rounded-full bg-line-strong/70 sm:hidden" aria-hidden="true"></div>

            <div class="flex shrink-0 items-start justify-between gap-4 px-6 pt-4 pb-3 sm:px-7 sm:pt-6">
                <div>
                    <h2 id="bu-more-title" class="font-display text-2xl font-medium tracking-tight text-ink">{{ __('More') }}</h2>
                    <p class="mt-0.5 text-sm text-ink-muted">{{ __('Everything else you can do here.') }}</p>
                </div>
                <button type="button" x-on:click="hide()"
                        class="-mr-2 inline-flex size-10 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink focus-visible:outline-2 focus-visible:outline-calm">
                    <x-bu::icon name="x" class="size-5" />
                    <span class="sr-only">{{ __('Close') }}</span>
                </button>
            </div>

            <div class="shrink-0 px-6 pb-3 sm:px-7 lg:hidden">
                @livewire('bu::search', ['variant' => 'sheet'])
            </div>

            <nav aria-label="{{ __('More') }}" class="overflow-y-auto overscroll-contain px-3 pb-5 sm:px-4 sm:pb-6">
                <div class="grid gap-x-3 gap-y-5 sm:grid-cols-2">
                    @foreach ($groups as $group)
                        <section aria-labelledby="bu-more-{{ $loop->index }}">
                            <h3 id="bu-more-{{ $loop->index }}" class="px-3 pb-1.5 text-xs font-medium tracking-wide text-ink-faint">{{ $group['label'] }}</h3>
                            <ul class="space-y-0.5">
                                @foreach ($group['items'] as $item)
                                    <li>
                                        <a href="{{ $item['url'] }}"
                                           @if ($item['active']) aria-current="page" @endif
                                           @if ($item['external'] ?? false) target="_blank" rel="noopener noreferrer" @endif
                                           @class([
                                               'group flex items-center gap-3 rounded-2xl px-3 py-2.5 text-[0.95rem] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-calm',
                                               'bg-calm-soft/60 font-medium text-ink' => $item['active'],
                                               'text-ink hover:bg-surface-sunken/70' => ! $item['active'],
                                           ])>
                                            <span @class([
                                                'inline-flex size-9 shrink-0 items-center justify-center rounded-xl border transition-colors',
                                                'border-calm/30 bg-surface text-calm-text' => $item['active'],
                                                'border-line/70 bg-canvas text-ink-muted group-hover:text-calm-text' => ! $item['active'],
                                            ])>
                                                @if ($item['icon'])
                                                    <x-filament::icon :icon="$item['icon']" class="size-[1.15rem]" />
                                                @else
                                                    <x-bu::icon name="grid" class="size-[1.15rem]" />
                                                @endif
                                            </span>
                                            {{ $item['label'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </nav>
        </div>
    </div>
</div>

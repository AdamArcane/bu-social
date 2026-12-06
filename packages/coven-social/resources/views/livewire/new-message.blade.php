<div>
    <div class="px-4 pt-5 sm:px-0 lg:pt-8">
        <a href="{{ route('coven.messages') }}" wire:navigate
           class="-ml-2 inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
            <x-coven::icon name="chevron-down" class="size-4 rotate-90" /> {{ __('Messages') }}
        </a>
        <h1 class="mt-3 font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('New message') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Who would you like to write to?') }}</p>
    </div>

    <div class="space-y-3 px-3 pt-4 sm:px-0">
        <form role="search" x-data x-on:submit.prevent class="relative" aria-label="{{ __('Find someone to message') }}">
            <label for="recipient-query" class="sr-only">{{ __('Name or @handle') }}</label>
            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-ink-faint">
                <x-coven::icon name="search" class="size-5" />
            </span>
            <input id="recipient-query" type="search" wire:model.live.debounce.300ms="query" maxlength="101" autofocus
                   autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="search"
                   placeholder="{{ __('Name or @handle') }}"
                   @if ($tooLong) aria-invalid="true" aria-describedby="recipient-query-error" @endif
                   class="w-full rounded-full border border-line bg-surface py-3 pr-11 pl-12 text-[1rem] text-ink shadow-soft transition-colors duration-200 placeholder:text-ink-faint focus:border-calm focus:ring-2 focus:ring-calm/25 focus:outline-none [&::-webkit-search-cancel-button]:hidden">
            <span class="absolute inset-y-0 right-4 flex items-center text-ink-faint" wire:loading wire:target="query">
                <x-coven::icon name="loader" class="size-4 animate-spin" />
                <span class="sr-only">{{ __('Searching') }}</span>
            </span>
        </form>

        @if ($tooLong)
            <p id="recipient-query-error" role="alert" class="px-4 text-sm text-warm-text">{{ __('That is a little long. Try 100 characters or fewer.') }}</p>
        @endif

        <div aria-live="polite">
            @if ($people->isNotEmpty())
                <h2 class="px-4 pt-2 pb-2.5 text-xs font-medium tracking-[0.08em] text-ink-muted uppercase sm:px-1">
                    {{ $searched ? __('People') : __('People you know') }}
                </h2>
                <ul class="overflow-hidden rounded-card border border-line/80 bg-surface">
                    @foreach ($people as $person)
                        <li wire:key="recipient-{{ $person['id'] }}" class="border-b border-line/60 last:border-b-0">
                            <a href="{{ $person['writeUrl'] }}" wire:navigate
                               class="group flex items-center gap-3.5 px-4 py-3 transition-colors duration-200 hover:bg-canvas/60 focus-visible:bg-canvas/60 focus-visible:outline-none sm:px-5">
                                <x-coven::avatar :name="$person['name']" :url="$person['avatar']" />
                                <span class="min-w-0 flex-1 leading-tight">
                                    <span class="block truncate text-[0.975rem] font-medium text-ink">{{ $person['name'] }}</span>
                                    <span class="block truncate text-sm text-ink-muted">{{ '@'.$person['handle'] }}</span>
                                </span>
                                <span class="inline-flex size-9 items-center justify-center rounded-full text-ink-faint transition-colors duration-200 group-hover:bg-calm-soft group-hover:text-calm-text">
                                    <x-coven::icon name="message" class="size-[1.1rem]" />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @elseif ($searched)
                <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-12 text-center">
                    <span class="inline-flex size-14 items-center justify-center rounded-full bg-warm-soft text-warm-text">
                        <x-coven::icon name="search" class="size-6" />
                    </span>
                    <h2 class="mt-5 font-display text-xl font-medium text-ink">{{ __('No one by that name') }}</h2>
                    <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">{{ __('Check the spelling, or try part of their name or handle. Some people keep their profiles private.') }}</p>
                </div>
            @elseif (! $tooLong)
                <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-12 text-center">
                    <span class="inline-flex size-14 items-center justify-center rounded-full bg-calm-soft text-calm-text">
                        <x-coven::icon name="users" class="size-6" />
                    </span>
                    <h2 class="mt-5 font-display text-xl font-medium text-ink">{{ __('Find someone to write to') }}</h2>
                    <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">{{ __('Search by name or @handle. As you follow people and join groups, they will show up here.') }}</p>
                </div>
            @endif
        </div>
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Before you write') }}</h2>
        <ul class="mt-4 space-y-2.5 text-sm leading-relaxed text-ink">
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-calm"></span>{{ __('Everyone chooses who can write to them. Only people you can message appear here.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-warm"></span>{{ __('Depending on their settings, your message goes straight to them or arrives as a request.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-bu-gold"></span>{{ __('Be gentle. Everyone here is carrying something.') }}</li>
        </ul>
    </section>
</x-slot:aside>

<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('People') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Find someone by their name or @handle.') }}</p>
    </div>

    <div class="space-y-3 px-3 sm:px-0">
        @if ($requests->isNotEmpty())
            <section aria-labelledby="friend-requests" class="animate-settle rounded-card border border-calm/30 bg-calm-soft/40 p-4 sm:p-5">
                <h2 id="friend-requests" class="flex items-center gap-2 font-display text-lg font-medium text-ink">
                    <x-bu::icon name="user-plus" class="size-5 text-calm-text" />
                    {{ trans_choice('{1} Someone would like to be friends|[2,*] :count people would like to be friends', $requests->count(), ['count' => $requests->count()]) }}
                </h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($requests as $person)
                        <li wire:key="request-{{ $person['id'] }}" class="flex items-center gap-3 rounded-2xl bg-surface px-3 py-3 shadow-soft">
                            <a href="{{ $person['url'] }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3">
                                <x-bu::avatar :name="$person['name']" :url="$person['avatar']" />
                                <span class="min-w-0 leading-tight">
                                    <span class="block truncate text-[0.95rem] font-medium text-ink">{{ $person['name'] }}</span>
                                    <span class="block truncate text-sm text-ink-muted">{{ '@'.$person['handle'] }}</span>
                                </span>
                            </a>
                            <button type="button" wire:click="acceptFriend('{{ $person['id'] }}')" wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-action px-3.5 py-1.5 text-sm font-medium text-on-ink transition-colors hover:bg-action/90 disabled:opacity-60">
                                {{ __('Accept') }}
                            </button>
                            <button type="button" wire:click="declineFriend('{{ $person['id'] }}')" wire:loading.attr="disabled"
                                    class="rounded-full px-2.5 py-1.5 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                                {{ __('Not now') }}
                            </button>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-ink-muted">{{ __('"Not now" is quiet: they are not told.') }}</p>
            </section>
        @endif

        <form role="search" x-data x-on:submit.prevent class="relative" aria-label="{{ __('Find people') }}">
            <label for="people-query" class="sr-only">{{ __('Name or @handle') }}</label>
            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-ink-faint">
                <x-bu::icon name="search" class="size-5" />
            </span>
            <input id="people-query" type="search" wire:model.live.debounce.350ms="query" maxlength="101"
                   autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="search"
                   placeholder="{{ __('Name or @handle') }}"
                   @if ($tooLong) aria-invalid="true" aria-describedby="people-query-error" @endif
                   class="w-full rounded-full border border-line bg-surface py-3 pr-11 pl-12 text-[1rem] text-ink shadow-soft transition-colors duration-200 placeholder:text-ink-faint focus:border-calm focus:ring-2 focus:ring-calm/25 focus:outline-none [&::-webkit-search-cancel-button]:hidden">
            <span class="absolute inset-y-0 right-4 flex items-center text-ink-faint" wire:loading wire:target="query">
                <x-bu::icon name="loader" class="size-4 animate-spin" />
                <span class="sr-only">{{ __('Searching') }}</span>
            </span>
        </form>

        @if ($tooLong)
            <p id="people-query-error" role="alert" class="px-4 text-sm text-warm-text">{{ __('That is a little long. Try 100 characters or fewer.') }}</p>
        @endif

        <div aria-live="polite" class="space-y-3">
            @if (! $searched && ! $tooLong && $people->isEmpty())
                <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-14 text-center">
                    <span class="inline-flex size-14 items-center justify-center rounded-full bg-calm-soft text-calm-text">
                        <x-bu::icon name="users" class="size-7" />
                    </span>
                    <h2 class="mt-5 font-display text-xl font-medium text-ink">{{ __('Looking for someone?') }}</h2>
                    <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">
                        {{ __('Search for someone by name, or start with @ to look up a handle. What you see of each person depends on what they choose to share.') }}
                    </p>
                </div>
            @elseif ($searched && $people->isEmpty())
                <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-12 text-center">
                    <span class="inline-flex size-14 items-center justify-center rounded-full bg-warm-soft text-warm-text">
                        <x-bu::icon name="search" class="size-6" />
                    </span>
                    <h2 class="mt-5 font-display text-xl font-medium text-ink">{{ __('No one by that name yet') }}</h2>
                    <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">
                        {{ __('Check the spelling, or try part of their name or handle.') }}
                    </p>
                </div>
            @elseif ($people->isNotEmpty())
                <h2 @class(['sr-only' => ! $suggesting, 'px-4 pt-2 font-display text-lg font-medium text-ink sm:px-1' => $suggesting])>{{ $suggesting ? __('Suggested for you') : __('Results') }}</h2>
                <ul class="space-y-2.5">
                    @foreach ($people as $person)
                        <li wire:key="person-{{ $person['id'] }}">
                            <a @if ($person['url']) href="{{ $person['url'] }}" @endif
                               class="animate-settle group flex items-start gap-3.5 rounded-card border border-line/80 bg-surface px-4 py-4 transition-[box-shadow,border-color] duration-300 hover:border-line-strong hover:shadow-soft focus-visible:ring-2 focus-visible:ring-calm/40 focus-visible:outline-none sm:px-5">
                                <x-bu::avatar :name="$person['name']" :url="$person['avatar']" size="lg" />
                                <div class="min-w-0 flex-1 leading-tight">
                                    <p class="truncate text-[1rem] font-medium text-ink">
                                        {{ $person['name'] }}
                                        @if ($person['isSelf'])
                                            <span class="ml-1 rounded-full bg-calm-soft px-2 py-0.5 align-middle text-[0.65rem] font-medium tracking-wide text-calm-text uppercase">{{ __('You') }}</span>
                                        @endif
                                        @if ($person['isNew'])
                                            <x-bu::new-chip />
                                        @endif
                                    </p>
                                    <p class="mt-0.5 truncate text-sm text-ink-muted">{{ '@'.$person['handle'] }}</p>
                                    @if ($person['bio'])
                                        <p class="mt-2 line-clamp-2 text-[0.95rem] leading-relaxed text-ink">{{ $person['bio'] }}</p>
                                    @endif
                                </div>
                                @if ($person['url'])
                                    <x-bu::icon name="chevron-down" class="mt-3 size-4 shrink-0 -rotate-90 text-ink-faint transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-ink-muted" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($hasMore)
                    <div class="flex justify-center py-6">
                        <button type="button" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore"
                                class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                            <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="loadMore" />
                            {{ __('Show more people') }}
                        </button>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Finding your people') }}</h2>
        <ul class="mt-4 space-y-2.5 text-sm leading-relaxed text-ink">
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-calm"></span>{{ __('Results are in alphabetical order, not by popularity.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-warm"></span>{{ __('People who have blocked you, or whom you have blocked, never appear.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-bu-gold"></span>{{ __('Private profiles stay private.') }}</li>
        </ul>
    </section>
</x-slot:aside>

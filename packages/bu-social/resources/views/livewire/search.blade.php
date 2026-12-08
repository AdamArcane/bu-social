@php($floating = $variant === 'rail')
<div x-data="{ focused: false }" x-on:keydown.escape="$wire.set('query', ''); $refs.field.blur()" x-on:click.outside="focused = false" @class(['relative', 'px-1' => $floating])>
    <form role="search" x-on:submit.prevent aria-label="{{ __('Search people and groups') }}" class="relative">
        <label for="bu-search-{{ $variant }}" class="sr-only">{{ __('Search people and groups') }}</label>
        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-faint">
            <x-bu::icon name="search" class="size-[1.15rem]" />
        </span>
        <input id="bu-search-{{ $variant }}" x-ref="field" type="search" wire:model.live.debounce.300ms="query" x-on:focus="focused = true"
               maxlength="101" autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="search"
               placeholder="{{ __('Search people and groups') }}"
               class="w-full rounded-full border border-line bg-surface py-2.5 pr-10 pl-11 text-[0.95rem] text-ink transition-colors duration-200 placeholder:text-ink-faint focus:border-calm focus:ring-2 focus:ring-calm/25 focus:outline-none [&::-webkit-search-cancel-button]:hidden">
        <span class="absolute inset-y-0 right-3.5 flex items-center text-ink-faint" wire:loading wire:target="query">
            <x-bu::icon name="loader" class="size-4 animate-spin" />
            <span class="sr-only">{{ __('Searching') }}</span>
        </span>
    </form>

    @if (trim($query) !== '')
        <div aria-live="polite"
             @if ($floating) x-cloak x-show="focused" @endif
             @class([
                 'mt-2',
                 'absolute inset-x-1 top-full z-40 max-h-[70dvh] overflow-y-auto rounded-card border border-line bg-surface p-2 shadow-lift' => $floating,
             ])>
            @if (! $searched)
                <p class="px-3 py-4 text-sm text-ink-muted">{{ __('Keep typing: two characters or more.') }}</p>
            @elseif ($people->isEmpty() && $groups->isEmpty())
                <p class="px-3 py-4 text-sm text-ink-muted">{{ __('No one and no group by that name. Check the spelling, or try part of it.') }}</p>
            @else
                @if ($people->isNotEmpty())
                    <section aria-labelledby="bu-search-people-{{ $variant }}">
                        <h3 id="bu-search-people-{{ $variant }}" class="px-3 pt-2 pb-1 text-xs font-medium tracking-wide text-ink-faint">{{ __('People') }}</h3>
                        <ul>
                            @foreach ($people as $person)
                                <li wire:key="search-person-{{ $person['handle'] }}">
                                    <a href="{{ $person['url'] }}" wire:navigate class="flex items-center gap-3 rounded-2xl px-3 py-2 transition-colors duration-200 hover:bg-surface-sunken/70 focus-visible:outline-2 focus-visible:outline-calm">
                                        <x-bu::avatar :name="$person['name']" :url="$person['avatar']" size="sm" />
                                        <span class="min-w-0 leading-tight">
                                            <span class="block truncate text-[0.95rem] font-medium text-ink">{{ $person['name'] }}</span>
                                            <span class="block truncate text-xs text-ink-muted">{{ '@'.$person['handle'] }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        @if ($morePeople)
                            <a href="{{ route('bu.people', ['q' => $query]) }}" wire:navigate class="mt-1 block rounded-2xl px-3 py-2 text-sm text-calm-text transition-colors hover:bg-surface-sunken/70">{{ __('See more people') }}</a>
                        @endif
                    </section>
                @endif

                @if ($groups->isNotEmpty())
                    <section aria-labelledby="bu-search-groups-{{ $variant }}">
                        <h3 id="bu-search-groups-{{ $variant }}" class="px-3 pt-3 pb-1 text-xs font-medium tracking-wide text-ink-faint">{{ __('Groups') }}</h3>
                        <ul>
                            @foreach ($groups as $group)
                                <li wire:key="search-group-{{ $group['url'] }}">
                                    <a href="{{ $group['url'] }}" wire:navigate class="flex items-center gap-3 rounded-2xl px-3 py-2 transition-colors duration-200 hover:bg-surface-sunken/70 focus-visible:outline-2 focus-visible:outline-calm">
                                        <x-bu::group-tile :style="$group['style']" class="size-8 rounded-xl" glyph="size-4" />
                                        <span class="min-w-0 flex-1 truncate text-[0.95rem] font-medium text-ink">{{ $group['name'] }}</span>
                                        @if ($group['private'])
                                            <x-bu::icon name="lock" class="size-3.5 shrink-0 text-ink-faint" />
                                            <span class="sr-only">{{ __('Private') }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endif
        </div>
    @endif
</div>

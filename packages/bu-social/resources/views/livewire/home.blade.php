<div x-data="buFeedTop" x-on:bu-feed-top.window="toTop()">
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Home') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Posts from people you follow and talk from your groups, newest first.') }}</p>
    </div>

    <div class="space-y-3 px-3 sm:px-0">
        @if ($firstWeek)
            <x-bu::first-week :steps="$firstWeek" :support="! $supportInCheckIn" wire:key="first-week" />
        @endif

        @livewire('bu::check-in-card')
        @livewire('bu::reflection-card')

        @livewire('bu::composer')

        <h2 class="sr-only" tabindex="-1" x-ref="feedStart">{{ __('Your feed') }}</h2>

        <nav aria-label="{{ __('Show in your feed') }}" class="flex items-center gap-1.5 px-1 pt-2 pb-1">
            @foreach ($filters as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        @class([
                            'rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors duration-200',
                            'bg-ink text-on-ink' => $show === $key,
                            'text-ink-muted hover:bg-surface-sunken/70 hover:text-ink' => $show !== $key,
                        ])>{{ $label }}</button>
            @endforeach
            <x-bu::icon name="loader" class="ml-1 size-4 animate-spin text-ink-faint" wire:loading wire:target="show" />
        </nav>

        {{-- New items wait here until the member asks for them; nothing moves on its own. --}}
        <div x-data="buLive(['feed'], {{ $pollSeconds }}, 'checkForNew')"
             class="pointer-events-none sticky top-[calc(env(safe-area-inset-top)+4.25rem)] z-20 flex h-0 justify-center lg:top-5">
            @if ($newCount > 0)
                <button type="button" wire:click="showNew" wire:loading.attr="disabled" wire:target="showNew"
                        class="animate-settle motion-reduce:animate-none pointer-events-auto inline-flex items-center gap-2 rounded-full bg-ink py-2 pr-4 pl-3.5 text-sm font-medium text-on-ink shadow-lift transition-colors duration-200 hover:bg-action-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-calm">
                    <x-bu::icon name="arrow-up" class="size-4" wire:loading.remove wire:target="showNew" />
                    <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="showNew" />
                    {{ $newCount >= $newCap ? __(':count+ new posts', ['count' => $newCap]) : trans_choice('1 new post|:count new posts', $newCount, ['count' => $newCount]) }}
                </button>
            @endif
        </div>
        <p class="sr-only" role="status" aria-live="polite">
            {{ $newCount > 0 ? ($newCount >= $newCap ? __(':count+ new posts', ['count' => $newCap]) : trans_choice('1 new post|:count new posts', $newCount, ['count' => $newCount])) : '' }}
        </p>

        @forelse ($items as $item)
            @if ($item instanceof \bu\Social\Feed\PostView)
                <x-bu::post-card :post="$item" :can-react="$canReact" :eager="$loop->index < 3" wire:key="post-{{ $item->id }}" />
            @else
                <x-bu::discussion-card :item="$item" wire:key="discussion-{{ $item->id }}" />
            @endif
        @empty
            @if ($show === 'groups')
                <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-14 text-center">
                    <span class="inline-flex size-14 items-center justify-center rounded-full bg-warm-soft text-warm-text">
                        <x-bu::icon name="compass" class="size-7" />
                    </span>
                    <h3 class="mt-5 font-display text-xl font-medium text-ink">{{ __('No group talk yet') }}</h3>
                    <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">
                        {{ __('New discussions from the groups you join will show up here.') }}
                    </p>
                    <a href="{{ route('bu.groups') }}" wire:navigate
                       class="mt-6 inline-flex items-center gap-2 rounded-full border border-line-strong px-5 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60">
                        <x-bu::icon name="compass" class="size-4" /> {{ __('Find a group') }}
                    </a>
                </div>
            @else
            <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-14 text-center">
                <span class="inline-flex size-14 items-center justify-center rounded-full bg-calm-soft text-calm-text">
                    <x-bu::icon name="sprout" class="size-7" />
                </span>
                <h3 class="mt-5 font-display text-xl font-medium text-ink">{{ __('A quiet start') }}</h3>
                <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">
                    {{ __('Nothing here yet, and that is fine. Share how you are doing, or something that helped you this week. Posts from people you follow and talk from your groups will gather here too.') }}
                </p>
                <button type="button" x-data x-on:click="window.dispatchEvent(new CustomEvent('bu-compose'))"
                        class="mt-6 inline-flex items-center gap-2 rounded-full border border-line-strong px-5 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60">
                    <x-bu::icon name="pen" class="size-4" /> {{ __('Write your first post') }}
                </button>
            </div>
            @endif
        @endforelse

        @if ($hasMore)
            <div x-data x-intersect.margin.400px="$wire.loadMore()" class="flex justify-center py-6">
                <button type="button" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore"
                        class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                    <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="loadMore" />
                    {{ __('Show more') }}
                </button>
            </div>
        @elseif ($items->isNotEmpty())
            <p class="py-8 text-center text-sm text-ink-faint">{{ __('You are all caught up.') }}</p>
        @endif
    </div>

</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ config('bu.brand.name') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ config('bu.brand.tagline') }}</p>
        <ul class="mt-4 space-y-2.5 text-sm text-ink">
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-calm"></span>{{ __('Reactions say thank you. Nothing is sorted by them.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-warm"></span>{{ __('Your feed is in order, never ranked.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-bu-gold"></span>{{ __('You choose who sees each post.') }}</li>
        </ul>
    </section>

    <section class="rounded-card border border-line bg-surface p-5 shadow-soft" aria-labelledby="your-groups-heading">
        <h2 id="your-groups-heading" class="text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('Your groups') }}</h2>
        @if ($joinedGroups->isEmpty())
            <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ __('Join a group and its discussions will show up in your feed.') }}</p>
        @else
            <ul class="mt-3 space-y-1">
                @foreach ($joinedGroups->take(5) as $joined)
                    @php($style = \bu\Social\Support\GroupStyle::for($joined->slug, $joined->icon_path))
                    <li>
                        <a href="{{ route('bu.groups.show', ['group' => $joined->slug]) }}" wire:navigate
                           class="-mx-2 flex items-center gap-2.5 rounded-xl px-2 py-1.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                            <x-bu::group-tile :style="$style" glyph="size-3.5" class="size-7 rounded-full" />
                            <span class="truncate">{{ $joined->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('bu.groups') }}" wire:navigate class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-calm-text hover:underline hover:underline-offset-4">
            {{ $joinedGroups->count() > 5 ? __('Show all :count groups', ['count' => $joinedGroups->count()]) : __('Find a group') }} <span aria-hidden="true">&rarr;</span>
        </a>
    </section>

    @if (\bu\Social\Promotions\Promotions::enabled())
        @livewire('bu::discover-more')
    @endif

    <x-bu::help-links />
</x-slot:aside>

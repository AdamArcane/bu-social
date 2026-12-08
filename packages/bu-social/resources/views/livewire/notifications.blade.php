<div>
    {{-- New notifications appear while the page is open. --}}
    <div x-data="buLive(['notifications'], {{ \bu\Social\Live\ClientConfig::pollSeconds('notifications') }}, '$refresh')" hidden></div>

    <div class="flex items-start justify-between gap-4 px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <div class="min-w-0">
            <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Notifications') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('What happened while you were away. Take it at your own pace.') }}</p>
        </div>
        @if (collect($rows)->contains('unread', true))
            <button type="button" wire:click="markAllRead" wire:loading.attr="disabled" wire:target="markAllRead"
                    class="mt-1 inline-flex shrink-0 items-center gap-1.5 rounded-full border border-line bg-surface px-3.5 py-1.5 text-sm font-medium text-ink-muted shadow-soft transition-colors duration-200 hover:border-line-strong hover:text-ink focus-visible:ring-2 focus-visible:ring-calm/40 focus-visible:outline-none disabled:opacity-60">
                <x-bu::icon name="check" class="size-4" />
                {{ __('Mark all read') }}
            </button>
        @endif
    </div>

    <div class="px-3 sm:px-0">
        @if ($rows === [])
            <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-14 text-center">
                <span class="inline-flex size-14 items-center justify-center rounded-full bg-calm-soft text-calm-text">
                    <x-bu::icon name="bell" class="size-7" />
                </span>
                <h2 class="mt-5 font-display text-xl font-medium text-ink">{{ __('All quiet') }}</h2>
                <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">{{ __('Friend requests, reactions, comments and kind words will show up here.') }}</p>
            </div>
        @else
            <ul class="divide-y divide-line/70 overflow-hidden rounded-card border border-line/80 bg-surface" aria-label="{{ __('Notifications') }}">
                @foreach ($rows as $row)
                    <li wire:key="notification-{{ $row['id'] }}" @class(['relative transition-colors', 'bg-calm-soft/25' => $row['unread']])>
                        {{-- Opening a notification reads it. One with nowhere to go is a button, so it can still be put away. --}}
                        @php($tag = $row['url'] ? 'a' : ($row['unread'] ? 'button' : 'div'))
                        <{{ $tag }} @if ($row['url']) href="{{ $row['url'] }}" wire:navigate @elseif ($row['unread']) type="button" @endif
                            @if ($row['unread']) wire:click="markRead('{{ $row['id'] }}')" @endif
                            @class(['flex items-start gap-3.5 px-4 py-4 sm:px-5', 'w-full text-left' => $tag === 'button', 'hover:bg-surface-sunken/50 focus-visible:bg-surface-sunken/50 focus-visible:outline-none' => $tag !== 'div'])>
                            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full {{ $row['tint'] }}">
                                <x-bu::icon :name="$row['icon']" class="size-[1.1rem]" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[0.98rem] leading-snug text-ink">{{ $row['text'] }}</span>
                                @if ($row['hint'])
                                    <span class="mt-0.5 block text-sm text-ink-muted">{{ $row['hint'] }}</span>
                                @endif
                                <time class="mt-1 block text-xs text-ink-faint" datetime="{{ $row['time']->toIso8601String() }}">{{ $row['time']->diffForHumans() }}</time>
                            </span>
                            @if ($row['unread'])
                                <span class="mt-2 size-2 shrink-0 rounded-full bg-warm" aria-hidden="true"></span>
                                <span class="sr-only">{{ __('New') }}</span>
                            @endif
                        </{{ $tag }}>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('No pressure') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
            {{ __('A day of warm thoughts arrives as one line, never a running count. Nobody is told when you have seen something, and nothing here expects a reply.') }}
        </p>
    </section>
</x-slot:aside>

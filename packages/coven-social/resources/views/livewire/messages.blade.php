<div>
    {{-- New messages show up in the list while it is open. --}}
    <div x-data="covenLive(['conversation'], {{ \Coven\Social\Live\ClientConfig::pollSeconds('conversation') * 3 }}, '$refresh')" hidden></div>

    <div class="flex items-end justify-between gap-4 px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <div>
            <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Messages') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('Private conversations, at your own pace.') }}</p>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
        <a href="{{ route('coven.messages.settings') }}" wire:navigate
           class="inline-flex size-10 items-center justify-center rounded-full text-ink-muted transition-colors duration-200 hover:bg-surface-sunken/70 hover:text-ink">
            <x-coven::icon name="settings" class="size-5" />
            <span class="sr-only">{{ __('Who can message you') }}</span>
        </a>
        <a href="{{ route('coven.messages.new') }}" wire:navigate
           class="inline-flex shrink-0 items-center gap-2 rounded-full bg-action px-4 py-2 text-sm font-medium text-on-ink shadow-soft transition-colors duration-200 hover:bg-action-hover">
            <x-coven::icon name="pen" class="size-4" />
            {{ __('New message') }}
        </a>
        </div>
    </div>

    <div class="space-y-3 px-3 sm:px-0">
        @if (session('coven.status'))
            <p role="status" class="animate-settle flex items-center gap-2.5 rounded-control border border-calm/25 bg-calm-soft/70 px-4 py-3 text-sm text-calm-text">
                <x-coven::icon name="shield" class="size-4 shrink-0" />
                {{ session('coven.status') }}
            </p>
        @endif

        @if ($requestCount > 0)
            <div role="tablist" aria-label="{{ __('Show') }}" class="inline-flex rounded-full border border-line bg-surface-sunken/60 p-1">
                @foreach (['inbox' => __('Conversations'), 'requests' => __('Requests')] as $key => $label)
                    <button type="button" role="tab" wire:click="show('{{ $key }}')"
                            aria-selected="{{ $box === $key ? 'true' : 'false' }}"
                            @class([
                                'relative inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-sm transition-colors duration-200',
                                'bg-surface font-medium text-ink shadow-soft' => $box === $key,
                                'text-ink-muted hover:text-ink' => $box !== $key,
                            ])>
                        {{ $label }}
                        @if ($key === 'requests')
                            <span class="min-w-5 rounded-full bg-warm-soft px-1.5 text-center text-xs font-medium tabular-nums text-warm-text">{{ $requestCount }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif

        @if ($box === 'requests')
            <p class="flex gap-3 rounded-card border border-line/80 bg-surface px-4 py-3.5 text-sm leading-relaxed text-ink-muted sm:px-5">
                <x-coven::icon name="inbox" class="mt-0.5 size-4 shrink-0 text-calm-text" />
                <span>{{ __('Your settings send these here first. They won’t know you have seen a request unless you reply, and you can remove one without them being told.') }} <a href="{{ route('coven.messages.settings') }}" wire:navigate class="text-calm-text underline decoration-calm/40 underline-offset-2 hover:decoration-calm">{{ __('Settings') }}</a></span>
            </p>
        @endif

        @if ($conversations->isEmpty())
            <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-14 text-center">
                <span class="inline-flex size-14 items-center justify-center rounded-full bg-calm-soft text-calm-text">
                    <x-coven::icon name="message" class="size-6" />
                </span>
                <h2 class="mt-5 font-display text-xl font-medium text-ink">{{ __('No conversations yet') }}</h2>
                <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">
                    {{ __('When you write to someone, or they write to you, it will appear here. Only the two of you can read it.') }}
                </p>
                <a href="{{ route('coven.messages.new') }}" wire:navigate
                   class="mt-6 inline-flex items-center gap-2 rounded-full border border-line-strong px-4 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60">
                    {{ __('Start a conversation') }}
                </a>
            </div>
        @else
            <h2 class="sr-only">{{ $box === 'requests' ? __('Message requests') : __('Conversations') }}</h2>
            <ul class="overflow-hidden rounded-card border border-line/80 bg-surface">
                @foreach ($conversations as $conversation)
                    <li wire:key="conversation-{{ $conversation['id'] }}" class="border-b border-line/60 last:border-b-0">
                        <a href="{{ $conversation['url'] }}" wire:navigate
                           class="group flex items-center gap-3.5 px-4 py-3.5 transition-colors duration-200 hover:bg-canvas/60 focus-visible:bg-canvas/60 focus-visible:outline-none sm:px-5">
                            <x-coven::avatar :name="$conversation['name']" :url="$conversation['avatar']" size="lg" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-baseline gap-2">
                                    <p @class(['min-w-0 flex-1 truncate text-[1rem]', 'font-semibold text-ink' => $conversation['unread'] > 0, 'font-medium text-ink' => $conversation['unread'] === 0])>
                                        {{ $conversation['name'] }}
                                    </p>
                                    @if ($conversation['muted'])
                                        <x-coven::icon name="bell-off" class="size-3.5 shrink-0 text-ink-faint" />
                                        <span class="sr-only">{{ __('Muted') }}</span>
                                    @endif
                                    <time datetime="{{ $conversation['whenIso'] }}" @class(['shrink-0 text-xs tabular-nums', 'font-medium text-warm-text' => $conversation['unread'] > 0 && ! $conversation['muted'], 'text-ink-faint' => $conversation['unread'] === 0 || $conversation['muted']])>{{ $conversation['when'] }}</time>
                                </div>
                                <div class="mt-0.5 flex items-center gap-3">
                                    <p @class(['min-w-0 flex-1 truncate text-sm', 'text-ink' => $conversation['unread'] > 0, 'text-ink-muted' => $conversation['unread'] === 0])>
                                        @if ($conversation['fromYou'])<span class="text-ink-faint">{{ __('You:') }}</span>@endif
                                        {{ $conversation['preview'] }}
                                    </p>
                                    @if ($conversation['unread'] > 0)
                                        <span @class(['size-2.5 shrink-0 rounded-full', 'bg-warm' => ! $conversation['muted'], 'bg-line-strong' => $conversation['muted']]) aria-hidden="true"></span>
                                        <span class="sr-only">{{ trans_choice(':count unread message|:count unread messages', $conversation['unread'], ['count' => $conversation['unread']]) }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Talking privately') }}</h2>
        <ul class="mt-4 space-y-2.5 text-sm leading-relaxed text-ink">
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-calm"></span>{{ __('Only the people in a conversation can read it.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-warm"></span>{{ __('No read receipts and no typing dots. Reply when you are ready.') }}</li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-bu-gold"></span><span>{{ __('You choose who can write to you, and how.') }} <a href="{{ route('coven.messages.settings') }}" wire:navigate class="text-calm-text underline decoration-calm/40 underline-offset-2 hover:decoration-calm">{{ __('Change who can message you') }}</a></span></li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-calm"></span>{{ __('If you block someone, neither of you can message the other.') }}</li>
        </ul>
    </section>
</x-slot:aside>

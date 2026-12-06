<div x-data="{
         newReply: false,
         toBottom(smooth) { this.newReply = false; this.$nextTick(() => window.scrollTo({ top: document.body.scrollHeight, behavior: smooth && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'smooth' : 'instant' })) },
         nearBottom() { return window.innerHeight + window.scrollY >= document.body.scrollHeight - 360 },
     }"
     x-init="toBottom(false)"
     x-on:coven-message-sent.window="toBottom(true)"
     x-on:coven-conversation-new.window="nearBottom() ? toBottom(true) : newReply = true"
     x-on:scroll.window.throttle.200ms="if (newReply && nearBottom()) newReply = false"
     class="-mb-12 flex min-h-[calc(100dvh-7.5rem)] flex-col lg:-mb-16 lg:min-h-dvh">

    {{-- Who you are talking with. Sits under the phone top bar, at the top of the page on desktop. --}}
    <header class="sticky top-14 z-20 border-b border-line/70 bg-canvas/90 px-3 py-2.5 backdrop-blur-md sm:px-0 lg:top-0 lg:pt-6">
        <div class="flex items-center gap-2">
            <a href="{{ route('coven.messages') }}" wire:navigate
               class="inline-flex size-10 shrink-0 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                <x-coven::icon name="arrow-left" class="size-5" />
                <span class="sr-only">{{ __('Back to messages') }}</span>
            </a>
            <a href="{{ $person['url'] }}" wire:navigate class="group flex min-w-0 flex-1 items-center gap-3 rounded-full py-1 pr-3">
                <x-coven::avatar :name="$person['name']" :url="$person['avatar']" />
                <span class="min-w-0 leading-tight">
                    <span class="block truncate font-display text-[1.15rem] font-medium text-ink group-hover:underline group-hover:decoration-line-strong group-hover:underline-offset-4">{{ $person['name'] }}</span>
                    <span class="block truncate text-xs text-ink-muted">
                        {{ '@'.$person['handle'] }}
                        @if ($summary?->muted)
                            <span class="ml-1 inline-flex items-center gap-1 text-ink-faint"><x-coven::icon name="bell-off" class="size-3" /> {{ __('Muted') }}</span>
                        @endif
                    </span>
                </span>
            </a>

            @if (! $isNew)
                <div x-data="{ open: false, confirming: false }" x-on:keydown.escape.window="open = false; confirming = false" x-on:click.outside="open = false; confirming = false" class="relative">
                    <button type="button" x-on:click="open = ! open; confirming = false" x-bind:aria-expanded="open" aria-haspopup="menu"
                            class="inline-flex size-10 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                        <x-coven::icon name="more" class="size-5" />
                        <span class="sr-only">{{ __('Conversation options') }}</span>
                    </button>
                    <div x-cloak x-show="open" role="menu"
                         x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                         class="absolute top-full right-0 z-40 mt-2 w-64 origin-top-right rounded-2xl border border-line bg-surface p-1.5 shadow-lift">
                        <template x-if="! confirming">
                            <div>
                                <a href="{{ $person['url'] }}" wire:navigate role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                                    <x-coven::icon name="user" class="size-4 text-ink-muted" /> {{ __('View profile') }}
                                </a>
                                <button type="button" role="menuitem" wire:click="toggleMute" x-on:click="open = false" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                                    <x-coven::icon :name="$summary->muted ? 'bell' : 'bell-off'" class="size-4 text-ink-muted" />
                                    {{ $summary->muted ? __('Unmute conversation') : __('Mute conversation') }}
                                </button>
                                @if (! $summary->isRequest && $repair === null)
                                    <button type="button" role="menuitem" wire:click="startRepair" x-on:click="open = false" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                                        <x-coven::icon name="heart" class="size-4 text-ink-muted" /> {{ __('Clear up a misunderstanding') }}
                                    </button>
                                @endif
                                <div class="my-1 h-px bg-line"></div>
                                <button type="button" role="menuitem" x-on:click="confirming = true" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-warm-text transition-colors hover:bg-warm-soft/60">
                                    <x-coven::icon name="ban" class="size-4" /> {{ __('Block :name', ['name' => \Illuminate\Support\Str::before($person['name'], ' ')]) }}
                                </button>
                            </div>
                        </template>
                        <template x-if="confirming">
                            <div class="p-2.5">
                                <p class="text-sm font-medium text-ink">{{ __('Block :name?', ['name' => $person['name']]) }}</p>
                                <p class="mt-1.5 text-[0.8rem] leading-relaxed text-ink-muted">{{ __('Neither of you will be able to message the other or see each other’s profiles. They won’t be told.') }}</p>
                                <div class="mt-3 flex justify-end gap-2">
                                    <button type="button" x-on:click="confirming = false" class="cs-btn cs-btn--ghost !min-h-9 !px-3.5">{{ __('Cancel') }}</button>
                                    <button type="button" wire:click="block" wire:loading.attr="disabled" class="cs-btn cs-btn--danger !min-h-9 !px-3.5">{{ __('Block') }}</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            @endif
        </div>
    </header>

    <div class="flex-1 px-3 sm:px-0">
        @if ($summary?->isRequest)
            <section class="animate-settle mt-4 rounded-card border border-warm/30 bg-warm-soft/50 p-4 sm:p-5" aria-labelledby="request-heading">
                <h2 id="request-heading" class="font-display text-[1.05rem] font-medium text-ink">{{ __('A message request') }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                    {{ __('Your settings sent this here first. :name won’t know you’ve seen it unless you reply.', ['name' => $person['name']]) }}
                </p>
                <div class="mt-3.5 flex flex-wrap gap-2">
                    <button type="button" wire:click="accept" class="cs-btn cs-btn--primary !min-h-9">{{ __('Accept') }}</button>
                    <button type="button" wire:click="ignore" class="cs-btn cs-btn--ghost !min-h-9">{{ __('Remove request') }}</button>
                </div>
            </section>
        @endif

        @if ($repair)
            <section class="mt-4 rounded-card border border-calm/30 bg-calm-soft/40 p-4 sm:p-5" aria-labelledby="repair-heading">
                <h2 id="repair-heading" class="font-display text-lg font-medium text-ink">{{ __('A chance to try again') }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                    {{ (string) $repair->started_by_profile_id === $viewerId ? __('You invited a fresh conversation.') : __(':name invited a fresh conversation.', ['name' => $person['name']]) }}
                    {{ __('There is no pressure to reply. If you want to, try saying what you meant or what you heard. You can also ask a question.') }}
                </p>
                <button type="button" wire:click="closeRepair" wire:loading.attr="disabled" wire:target="closeRepair" class="mt-3 text-sm font-medium text-calm-text underline underline-offset-4 hover:text-ink">
                    {{ __('Put this aside') }}
                </button>
            </section>
        @endif

        <p class="sr-only" role="status" aria-live="polite">{{ $notice }}</p>
        @if ($notice !== '')
            <p wire:key="notice-{{ md5($notice) }}" x-data="{ shown: true }" x-show="shown" x-init="setTimeout(() => shown = false, 6000)" x-transition.opacity.duration.300ms
               class="animate-settle mt-4 flex items-start gap-2.5 rounded-control border border-calm/25 bg-calm-soft/70 px-4 py-3 text-sm text-calm-text" aria-hidden="true">
                <x-coven::icon name="shield" class="mt-0.5 size-4 shrink-0" /> {{ $notice }}
            </p>
        @endif

        <section aria-label="{{ __('Messages') }}" class="pt-4 pb-4">
            @if ($hasEarlier)
                <div class="flex justify-center pb-2">
                    <button type="button" wire:click="loadEarlier" wire:loading.attr="disabled" wire:target="loadEarlier"
                            class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                        <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="loadEarlier" />
                        {{ __('Earlier messages') }}
                    </button>
                </div>
            @endif

            @if ($days->isEmpty())
                <div class="flex flex-col items-center px-6 py-16 text-center">
                    <x-coven::avatar :name="$person['name']" :url="$person['avatar']" size="lg" class="!size-16 !text-xl" />
                    <h2 class="mt-4 font-display text-xl font-medium text-ink">{{ __('Say hello to :name', ['name' => \Illuminate\Support\Str::before($person['name'], ' ')]) }}</h2>
                    <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">
                        {{ __('Messages are private between the two of you. There’s no rush to reply, and no one sees when you have read something.') }}
                    </p>
                </div>
            @endif

            @foreach ($days as $day => $messages)
                <div wire:key="day-{{ $day }}">
                    <div class="sticky top-[7.75rem] z-10 flex justify-center py-3 lg:top-[5.75rem]">
                        <span class="rounded-full bg-canvas/90 px-3 py-1 text-xs font-medium text-ink-faint backdrop-blur">{{ $day }}</span>
                    </div>
                    <ol class="space-y-1">
                        @foreach ($messages->values() as $index => $message)
                            @php
                                $next = $messages->values()->get($index + 1);
                                $previous = $messages->values()->get($index - 1);
                                $endsCluster = $next === null || $next['sender'] !== $message['sender'] || $next['time'] !== $message['time'];
                                $startsCluster = $previous === null || $previous['sender'] !== $message['sender'];
                            @endphp
                            <li wire:key="message-{{ $message['id'] }}"
                                @class(['group flex items-end gap-1.5', 'flex-row-reverse' => $message['mine'], 'pt-2' => $startsCluster && $index > 0])
                                x-data="{ open: false, mode: 'menu' }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
                                <div @class(['flex max-w-[82%] flex-col sm:max-w-[75%]', 'items-end' => $message['mine'], 'items-start' => ! $message['mine']])>
                                    @if ($message['removed'])
                                        <p class="rounded-2xl border border-dashed border-line-strong px-4 py-2 text-sm text-ink-faint italic">{{ __('Message removed') }}</p>
                                    @else
                                        <div @class([
                                            'rounded-[1.25rem] px-4 py-2.5 text-[0.975rem] leading-relaxed break-words whitespace-pre-line',
                                            'bg-calm-soft text-ink' => $message['mine'],
                                            'border border-line/80 bg-surface text-ink' => ! $message['mine'],
                                            'rounded-br-md' => $message['mine'] && $endsCluster,
                                            'rounded-bl-md' => ! $message['mine'] && $endsCluster,
                                        ])>{{ $message['body'] }}</div>
                                    @endif
                                    @if ($endsCluster)
                                        <time datetime="{{ $message['iso'] }}" class="mt-1 px-2 text-[0.7rem] text-ink-faint tabular-nums">{{ $message['time'] }}</time>
                                    @endif
                                </div>

                                @if (! $message['removed'])
                                    <div class="relative mb-6 shrink-0">
                                        <button type="button" x-on:click="open = ! open; mode = 'menu'" x-bind:aria-expanded="open" aria-haspopup="menu"
                                                class="inline-flex size-8 items-center justify-center rounded-full text-ink-faint opacity-60 transition hover:bg-surface-sunken/70 hover:text-ink focus-visible:opacity-100 sm:opacity-0 sm:group-hover:opacity-100"
                                                x-bind:class="open && '!opacity-100'">
                                            <x-coven::icon name="more" class="size-4" />
                                            <span class="sr-only">{{ __('Message options') }}</span>
                                        </button>
                                        <div x-cloak x-show="open" role="menu"
                                             x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                             @class(['absolute bottom-full z-30 mb-1 w-72 rounded-2xl border border-line bg-surface p-1.5 shadow-lift', 'right-0 origin-bottom-right' => $message['mine'], 'left-0 origin-bottom-left' => ! $message['mine']])>
                                            @if ($message['mine'])
                                                <div x-show="mode === 'menu'">
                                                    <button type="button" role="menuitem" x-on:click="mode = 'confirm'" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-warm-text transition-colors hover:bg-warm-soft/60">
                                                        <x-coven::icon name="trash" class="size-4" /> {{ __('Delete message') }}
                                                    </button>
                                                </div>
                                                <div x-show="mode === 'confirm'" class="p-2.5">
                                                    <p class="text-sm text-ink">{{ __('Delete this message for everyone?') }}</p>
                                                    <div class="mt-3 flex justify-end gap-2">
                                                        <button type="button" x-on:click="open = false" class="cs-btn cs-btn--ghost !min-h-9 !px-3.5">{{ __('Cancel') }}</button>
                                                        <button type="button" wire:click="deleteMessage('{{ $message['id'] }}')" x-on:click="open = false" class="cs-btn cs-btn--danger !min-h-9 !px-3.5">{{ __('Delete') }}</button>
                                                    </div>
                                                </div>
                                            @else
                                                <div x-show="mode === 'menu'">
                                                    <button type="button" role="menuitem" x-on:click="mode = 'report'" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                                                        <x-coven::icon name="flag" class="size-4 text-ink-muted" /> {{ __('Report message') }}
                                                    </button>
                                                </div>
                                                <div x-show="mode === 'report'">
                                                    <p class="px-3 pt-2 pb-1.5 text-xs font-medium tracking-[0.06em] text-ink-muted uppercase">{{ __('What’s wrong?') }}</p>
                                                    @foreach ($reasons as $key => $label)
                                                        <button type="button" role="menuitem" wire:click="report('{{ $message['id'] }}', '{{ $key }}')" x-on:click="open = false"
                                                                class="flex w-full items-center rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                                                            {{ $label }}
                                                        </button>
                                                    @endforeach
                                                    <p class="px-3 pt-1.5 pb-2 text-[0.75rem] leading-relaxed text-ink-muted">
                                                        {{ __('Moderators will see this message. :name won’t be told who reported it.', ['name' => \Illuminate\Support\Str::before($person['name'], ' ')]) }}
                                                    </p>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </section>
    </div>

    @if ($conversationId !== null)
        {{-- Replies arrive while you are here. Reading further up? They wait behind a button instead. --}}
        <div x-data="covenLive(['conversation'], {{ $pollSeconds }}, 'poll', @js($conversationId))" class="pointer-events-none sticky bottom-[calc(4rem+4.75rem)] z-20 flex h-0 justify-center lg:bottom-[5.75rem]">
            <button type="button" x-show="newReply" style="display: none" x-on:click="toBottom(true)"
                    x-transition:enter="transition-opacity ease-[var(--ease-calm)] duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="transition-opacity ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                    class="pointer-events-auto -translate-y-[calc(100%+0.75rem)] inline-flex items-center gap-2 rounded-full bg-ink py-2 pr-4 pl-3.5 text-sm font-medium text-on-ink shadow-lift transition-colors duration-200 hover:bg-action-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-calm">
                <x-coven::icon name="arrow-down" class="size-4" /> {{ __('New reply') }}
            </button>
        </div>
        <p class="sr-only" role="status" aria-live="polite" x-text="newReply ? @js(__('New reply')) : ''"></p>
    @endif

    {{-- The composer stays above the phone tab bar and the keyboard. --}}
    <form wire:submit="send"
          class="sticky bottom-16 z-20 border-t border-line/70 bg-canvas/92 px-3 pt-3 pb-3 backdrop-blur-md sm:px-0 lg:bottom-0 lg:pb-6"
          x-data="{
              grow() { const field = this.$refs.field; field.style.height = 'auto'; field.style.height = Math.min(field.scrollHeight, 200) + 'px' },
              length: 0,
          }"
          x-on:coven-message-sent.window="$nextTick(() => { length = 0; grow(); $refs.field.focus() })">
        <label for="message-body" class="sr-only">{{ __('Message :name', ['name' => $person['name']]) }}</label>
        <div class="flex items-end gap-2 rounded-[1.5rem] border border-line bg-surface p-1.5 pl-4 shadow-soft transition-[border-color,box-shadow] duration-200 focus-within:border-calm focus-within:ring-2 focus-within:ring-calm/20">
            <textarea id="message-body" x-ref="field" wire:model="body" rows="1" maxlength="{{ $maxLength }}"
                      x-init="grow(); length = $el.value.length"
                      x-on:input="grow(); length = $el.value.length"
                      x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing && window.matchMedia('(hover: hover)').matches) { $event.preventDefault(); if ($el.value.trim() !== '') $wire.send() }"
                      placeholder="{{ __('Write a message…') }}"
                      @error('body') aria-invalid="true" aria-describedby="message-error" @enderror
                      class="max-h-[200px] min-h-10 flex-1 resize-none border-0 bg-transparent py-2 text-[1rem] leading-relaxed text-ink placeholder:text-ink-faint focus:ring-0 focus:outline-none"></textarea>
            <button type="submit" wire:loading.attr="disabled" wire:target="send"
                    x-bind:disabled="length === 0"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-action text-on-ink transition-[background-color,opacity,transform] duration-200 hover:bg-action-hover active:scale-95 disabled:opacity-35">
                <x-coven::icon name="send" class="size-[1.05rem]" wire:loading.remove wire:target="send" />
                <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="send" />
                <span class="sr-only">{{ __('Send') }}</span>
            </button>
        </div>
        <div class="flex min-h-5 items-center justify-between gap-3 px-4 pt-1.5 text-xs">
            @error('body')
                <p id="message-error" role="alert" class="text-warm-text">{{ $message }}</p>
            @else
                <p class="hidden text-ink-faint lg:block">{{ __('Enter to send, Shift + Enter for a new line') }}</p>
            @enderror
            <p x-cloak x-show="length > {{ $maxLength - 300 }}" class="ml-auto tabular-nums text-ink-faint"><span x-text="{{ $maxLength }} - length"></span> {{ __('left') }}</p>
        </div>
    </form>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-2 shadow-soft">
        <div class="flex items-center justify-between px-3 pt-2.5 pb-1.5">
            <h2 class="text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('Conversations') }}</h2>
            <a href="{{ route('coven.messages.new') }}" wire:navigate class="inline-flex size-8 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                <x-coven::icon name="pen" class="size-4" /><span class="sr-only">{{ __('New message') }}</span>
            </a>
        </div>
        @forelse ($others as $other)
            <a href="{{ $other['url'] }}" wire:navigate wire:key="aside-{{ $other['id'] }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition-colors hover:bg-canvas/70">
                <x-coven::avatar :name="$other['name']" :url="$other['avatar']" size="sm" />
                <span class="min-w-0 flex-1 leading-tight">
                    <span @class(['block truncate text-sm', 'font-semibold text-ink' => $other['unread'] > 0, 'font-medium text-ink' => $other['unread'] === 0])>{{ $other['name'] }}</span>
                    <span class="block truncate text-xs text-ink-muted">{{ $other['fromYou'] ? __('You:').' ' : '' }}{{ $other['preview'] }}</span>
                </span>
                @if ($other['unread'] > 0 && ! $other['muted'])
                    <span class="size-2 shrink-0 rounded-full bg-warm" aria-hidden="true"></span>
                @endif
            </a>
        @empty
            <p class="px-3 pt-1 pb-3 text-sm leading-relaxed text-ink-muted">{{ __('Your other conversations will show here.') }}</p>
        @endforelse
    </section>
</x-slot:aside>

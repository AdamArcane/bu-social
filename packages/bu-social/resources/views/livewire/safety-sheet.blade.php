@php
    $noun = match ($targetType) {
        'post' => __('post'),
        'discussion' => __('discussion'),
        'reply' => __('reply'),
        default => __('profile'),
    };
@endphp
<div x-data="{
         open: $wire.entangle('open'),
         opening: false,
         opener: null,
     }"
     x-on:bu-safety-opening.window="opener = document.activeElement; opening = ['report', 'block', 'delete-post'].includes($event.detail?.action)"
     x-effect="if (open) { opening = false }"
     x-on:keydown.escape.window="if (open) { open = false; $nextTick(() => opener?.focus()) }">

    {{-- The sheet: bottom sheet on phones, centred dialog on larger screens. --}}
    <div x-cloak x-show="open || opening" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6"
         role="dialog" aria-modal="true" aria-labelledby="bu-safety-title">
        <div x-show="open || opening"
             x-transition:enter="transition-opacity ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             x-on:click="open = false; opening = false; $nextTick(() => opener?.focus())"
             class="absolute inset-0 bg-ink/40 backdrop-blur-[3px]" aria-hidden="true"></div>

        <div x-show="open || opening" x-trap.inert.noscroll="open"
             x-transition:enter="transition ease-[var(--ease-calm)] duration-300" x-transition:enter-start="translate-y-8 opacity-0 sm:translate-y-2 sm:scale-[0.98]" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="translate-y-6 opacity-0 sm:translate-y-1"
             class="pb-safe relative flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-[1.75rem] border border-line bg-surface shadow-lift sm:max-w-lg sm:rounded-card">
            <div class="mx-auto mt-2.5 h-1 w-10 shrink-0 rounded-full bg-line-strong/70 sm:hidden" aria-hidden="true"></div>

            {{-- While the first round trip is in flight. --}}
            <div x-show="opening && ! open" class="flex items-center justify-center px-6 py-16" aria-hidden="true">
                <x-bu::icon name="loader" class="size-6 animate-spin text-ink-faint" />
            </div>

            <div x-show="open" class="overflow-y-auto overscroll-contain px-6 pt-4 pb-6 sm:px-7 sm:pt-6">
                @if ($view === 'report')
                    <form wire:submit="submitReport">
                        <h2 id="bu-safety-title" class="font-display text-2xl font-medium tracking-tight text-ink">
                            {{ $isProfile ? __('Report :name', ['name' => $name]) : __('What’s wrong with this :noun?', ['noun' => $noun]) }}
                        </h2>
                        <p class="mt-1 text-sm text-ink-muted">{{ __('Your report is private. :name will not be told who sent it.', ['name' => $name]) }}</p>

                        <fieldset class="mt-5">
                            <legend class="sr-only">{{ __('Reason') }}</legend>
                            <div class="space-y-2">
                                @foreach ($reasons as $key => $option)
                                    <label wire:key="reason-{{ $key }}" @class([
                                        'flex cursor-pointer items-start gap-3 rounded-2xl border px-4 py-3 transition-colors duration-200',
                                        'border-calm/60 bg-calm-soft/40' => $reason === $key && $key !== 'worried',
                                        'border-warm/60 bg-warm-soft/60' => $reason === $key && $key === 'worried',
                                        'border-line hover:border-line-strong hover:bg-surface-sunken/40' => $reason !== $key,
                                    ])>
                                        <input type="radio" wire:model.live="reason" value="{{ $key }}" class="mt-1 size-4 accent-[var(--color-calm-text)]">
                                        <span class="min-w-0">
                                            <span class="flex items-center gap-1.5 text-[0.95rem] font-medium text-ink">
                                                @if ($key === 'worried')
                                                    <x-bu::icon name="heart" class="size-4 text-warm-text" />
                                                @endif
                                                {{ $option['label'] }}
                                            </span>
                                            <span class="block text-sm text-ink-muted">{{ $option['hint'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('reason') <p class="cs-error mt-2 px-1">{{ $message }}</p> @enderror
                        </fieldset>

                        @if ($reason === 'worried')
                            <div class="mt-4 flex items-start gap-3 rounded-2xl bg-warm-soft/60 p-4 text-sm leading-relaxed text-ink">
                                <x-bu::icon name="life-buoy" class="mt-0.5 size-4 shrink-0 text-warm-text" />
                                <p>
                                    {{ __('Thank you for looking out for them. Reports are not monitored around the clock and this is not an emergency service. If their life may be at risk right now, please contact your local emergency number.') }}
                                    <a href="{{ route('bu.support') }}" target="_blank" class="font-medium text-warm-text underline underline-offset-4">{{ __('Support you can share') }}</a>
                                </p>
                            </div>
                        @endif

                        <div class="mt-4">
                            <label for="safety-details" class="cs-label">
                                {{ __('Anything you would like us to know?') }}
                                @if ($reason !== 'other') <span class="font-normal text-ink-faint">{{ __('(optional)') }}</span> @endif
                            </label>
                            <textarea id="safety-details" wire:model="details" rows="3" maxlength="2000" class="cs-input resize-none leading-relaxed"></textarea>
                            @error('details') <p class="cs-error mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="mt-6 flex items-center justify-end gap-2">
                            <button type="button" x-on:click="open = false" class="cs-btn text-ink-muted hover:text-ink">{{ __('Cancel') }}</button>
                            <button type="submit" class="cs-btn cs-btn--primary" wire:loading.attr="disabled" wire:target="submitReport">
                                <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="submitReport" />
                                {{ __('Send report') }}
                            </button>
                        </div>
                    </form>

                @elseif ($view === 'reported' || $view === 'already')
                    <div class="text-center sm:text-left">
                        <span class="inline-flex size-12 items-center justify-center rounded-full bg-calm-soft text-calm-text">
                            <x-bu::icon name="check" class="size-6" />
                        </span>
                        <h2 id="bu-safety-title" class="mt-4 font-display text-2xl font-medium tracking-tight text-ink">
                            {{ $view === 'already' ? __('You have already reported this') : __('Thank you for telling us') }}
                        </h2>
                        <p class="mt-2 text-[0.95rem] leading-relaxed text-ink-muted">
                            @if ($reason === 'worried')
                                {{ __('We will look as soon as we can. If you feel able to, a kind message to them can mean a lot.') }}
                            @else
                                {{ __('Someone who looks after :brand will read it and decide what to do. You will not hear about the outcome, but it does not go unseen.', ['brand' => $brand]) }}
                            @endif
                        </p>
                    </div>

                    @if ($handle !== '')
                        <div class="mt-6 rounded-2xl border border-line bg-canvas/50 p-4">
                            <p class="text-sm font-medium text-ink">{{ __('You can also step back from :name', ['name' => $name]) }}</p>
                            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                <button type="button" wire:click="muteAfterReport" class="cs-btn cs-btn--ghost justify-start">
                                    <x-bu::icon name="bell-off" class="size-4" /> {{ __('Mute') }}
                                </button>
                                <button type="button" wire:click="blockAfterReport" class="cs-btn cs-btn--ghost justify-start">
                                    <x-bu::icon name="ban" class="size-4" /> {{ __('Block') }}
                                </button>
                            </div>
                        </div>
                    @endif

                    <div class="mt-6 flex justify-end">
                        <button type="button" x-on:click="open = false" class="cs-btn cs-btn--primary">{{ __('Done') }}</button>
                    </div>

                @elseif ($view === 'block')
                    <h2 id="bu-safety-title" class="font-display text-2xl font-medium tracking-tight text-ink">{{ __('Block :name?', ['name' => $name]) }}</h2>
                    <ul class="mt-4 space-y-2.5 text-[0.95rem] leading-relaxed text-ink">
                        <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-sand" aria-hidden="true"></span>{{ __('You will not see each other’s profiles, posts or replies, whatever privacy level either of you uses.') }}</li>
                        <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-sand" aria-hidden="true"></span>{{ __('Neither of you can message the other, and any follows between you end.') }}</li>
                        <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-sand" aria-hidden="true"></span>{{ __('They are not told. You can unblock them later from Muted and blocked.') }}</li>
                    </ul>
                    <div class="mt-6 flex items-center justify-end gap-2">
                        <button type="button" x-on:click="open = false" class="cs-btn text-ink-muted hover:text-ink">{{ __('Cancel') }}</button>
                        <button type="button" wire:click="confirmBlock" class="cs-btn cs-btn--danger" wire:loading.attr="disabled" wire:target="confirmBlock">
                            <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="confirmBlock" />
                            {{ __('Block') }}
                        </button>
                    </div>

                @elseif ($view === 'delete')
                    <h2 id="bu-safety-title" class="font-display text-2xl font-medium tracking-tight text-ink">{{ __('Delete this post?') }}</h2>
                    <ul class="mt-4 space-y-2.5 text-[0.95rem] leading-relaxed text-ink">
                        <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-sand" aria-hidden="true"></span>{{ __('It disappears from every feed, your profile and its own page, for everyone.') }}</li>
                        <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-sand" aria-hidden="true"></span>{{ __('Its comments and reactions go with it. This cannot be undone.') }}</li>
                    </ul>
                    <div class="mt-6 flex items-center justify-end gap-2">
                        <button type="button" x-on:click="open = false" class="cs-btn text-ink-muted hover:text-ink">{{ __('Keep it') }}</button>
                        <button type="button" wire:click="confirmDelete" class="cs-btn cs-btn--danger" wire:loading.attr="disabled" wire:target="confirmDelete">
                            <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="confirmDelete" />
                            {{ __('Delete post') }}
                        </button>
                    </div>

                @elseif ($view === 'blocked')
                    <span class="inline-flex size-12 items-center justify-center rounded-full bg-calm-soft text-calm-text">
                        <x-bu::icon name="shield" class="size-6" />
                    </span>
                    <h2 id="bu-safety-title" class="mt-4 font-display text-2xl font-medium tracking-tight text-ink">{{ __(':name is blocked', ['name' => $name]) }}</h2>
                    <p class="mt-2 text-[0.95rem] leading-relaxed text-ink-muted">{{ __('You will not see each other here any more.') }}
                        @if (Route::has('bu.safety.settings'))
                            <a href="{{ route('bu.safety.settings') }}" wire:navigate class="font-medium text-calm-text underline-offset-4 hover:underline">{{ __('Muted and blocked') }}</a>
                        @endif
                    </p>
                    <div class="mt-6 flex justify-end">
                        <button type="button" x-on:click="open = false" class="cs-btn cs-btn--primary">{{ __('Done') }}</button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Toast: quiet confirmation with Undo, above the phone tab bar. --}}
    @if ($toast)
        <div wire:key="safety-toast-{{ md5($toast['message']) }}"
             x-data="{ shown: true }" x-init="setTimeout(() => { shown = false; setTimeout(() => $wire.dismissToast(), 300) }, 6000)"
             x-show="shown" x-transition.opacity.duration.300ms
             class="pointer-events-none fixed inset-x-0 bottom-20 z-50 flex justify-center px-4 lg:bottom-8" role="status" aria-live="polite">
            <div class="animate-settle pointer-events-auto flex max-w-md items-center gap-3 rounded-full bg-ink py-2.5 pr-2.5 pl-5 text-sm text-on-ink shadow-lift">
                <span class="min-w-0">{{ $toast['message'] }}</span>
                @if ($toast['undo'])
                    <button type="button" wire:click="undo" class="shrink-0 rounded-full bg-on-ink/10 px-3.5 py-1.5 font-medium transition-colors hover:bg-on-ink/20">{{ __('Undo') }}</button>
                @else
                    <button type="button" wire:click="dismissToast" class="shrink-0 rounded-full p-1.5 transition-colors hover:bg-on-ink/10">
                        <x-bu::icon name="x" class="size-4" /><span class="sr-only">{{ __('Dismiss') }}</span>
                    </button>
                @endif
            </div>
        </div>
    @endif
</div>

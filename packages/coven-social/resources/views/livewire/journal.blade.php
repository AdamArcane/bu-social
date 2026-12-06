<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Check-ins and reflections') }}</h1>
        <p class="mt-1 flex items-center gap-1.5 text-sm text-ink-muted"><x-coven::icon name="lock" class="size-3.5" /> {{ __('Only you can see this page.') }}</p>
    </div>

    <div class="space-y-6 px-3 sm:px-0">
        <section aria-labelledby="journal-settings" class="rounded-card border border-line/80 bg-surface px-4 py-2 sm:px-5">
            <h2 id="journal-settings" class="sr-only">{{ __('What Home offers you') }}</h2>
            <div class="divide-y divide-line/60">
                <x-coven::switch id="setting-check-in" model="checkInCard" :label="__('Daily check-in')"
                                 :hint="__('A private “How are you today?” at the top of Home. Skipping a day is always fine.')" />
                <x-coven::switch id="setting-reflection" model="weeklyReflection" :label="__('Weekly reflection')"
                                 :hint="__('One gentle question on the weekend, about the week behind you.')" />
            </div>
        </section>

        <section aria-labelledby="journal-check-ins" class="space-y-2.5">
            <h2 id="journal-check-ins" class="px-1 text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('Check-ins') }}</h2>
            @forelse ($checkIns as $checkIn)
                <article wire:key="check-in-{{ $checkIn->getKey() }}" x-data="{ confirming: false }"
                         class="flex items-start gap-3 rounded-card border border-line/70 bg-surface px-4 py-3.5 sm:px-5">
                    <div class="w-24 shrink-0 pt-0.5">
                        <p class="text-sm font-medium text-ink">{{ $checkIn->checked_in_on->translatedFormat('D j M') }}</p>
                        <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $checkIn->feeling->tint() }}">{{ $checkIn->feeling->label() }}</span>
                    </div>
                    <p class="min-w-0 flex-1 pt-0.5 text-[0.95rem] leading-relaxed break-words whitespace-pre-line {{ $checkIn->note ? 'text-ink' : 'text-ink-faint' }}">{{ $checkIn->note ?: __('No note') }}</p>
                    <div class="shrink-0">
                        <button type="button" x-show="! confirming" x-on:click="confirming = true" class="rounded-full p-1.5 text-ink-faint transition-colors hover:bg-surface-sunken/70 hover:text-ink-muted">
                            <x-coven::icon name="trash" class="size-4" /><span class="sr-only">{{ __('Remove this check-in') }}</span>
                        </button>
                        <span x-cloak x-show="confirming" class="inline-flex items-center gap-1 text-sm">
                            <button type="button" x-on:click="confirming = false" class="rounded-full px-2.5 py-1 text-ink-muted hover:bg-surface-sunken/70">{{ __('Keep') }}</button>
                            <button type="button" wire:click="forgetCheckIn({{ $checkIn->getKey() }})" class="rounded-full px-2.5 py-1 text-warm-text hover:bg-warm-soft/60">{{ __('Remove') }}</button>
                        </span>
                    </div>
                </article>
            @empty
                <p class="px-1 text-[0.95rem] text-ink-muted">{{ __('No check-ins yet. When you answer “How are you today?” on Home, it is kept here.') }}</p>
            @endforelse
        </section>

        <section aria-labelledby="journal-reflections" class="space-y-2.5">
            <h2 id="journal-reflections" class="px-1 text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('Weekly reflections') }}</h2>
            @forelse ($reflections as $reflection)
                <article wire:key="reflection-{{ $reflection->getKey() }}" x-data="{ confirming: false }"
                         class="rounded-card border border-line/70 bg-surface px-4 py-4 sm:px-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs text-ink-faint">{{ __('Week of :date', ['date' => $reflection->week_of->translatedFormat('j F Y')]) }}</p>
                            <h3 class="mt-0.5 font-display text-base font-medium text-ink-muted">{{ $reflection->prompt }}</h3>
                        </div>
                        <div class="shrink-0">
                            <button type="button" x-show="! confirming" x-on:click="confirming = true" class="rounded-full p-1.5 text-ink-faint transition-colors hover:bg-surface-sunken/70 hover:text-ink-muted">
                                <x-coven::icon name="trash" class="size-4" /><span class="sr-only">{{ __('Remove this reflection') }}</span>
                            </button>
                            <span x-cloak x-show="confirming" class="inline-flex items-center gap-1 text-sm">
                                <button type="button" x-on:click="confirming = false" class="rounded-full px-2.5 py-1 text-ink-muted hover:bg-surface-sunken/70">{{ __('Keep') }}</button>
                                <button type="button" wire:click="forgetReflection({{ $reflection->getKey() }})" class="rounded-full px-2.5 py-1 text-warm-text hover:bg-warm-soft/60">{{ __('Remove') }}</button>
                            </span>
                        </div>
                    </div>
                    <p class="mt-2 text-[1rem] leading-relaxed break-words whitespace-pre-line text-ink">{{ $reflection->body }}</p>
                </article>
            @empty
                <p class="px-1 text-[0.95rem] text-ink-muted">
                    {{ $weeklyReflection ? __('Your first reflection will be offered on Home this weekend.') : __('Turn on the weekly reflection above if you would like one gentle question each weekend.') }}
                </p>
            @endforelse
        </section>
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Words, not scores') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
            {{ __('There are no charts, streaks or reminders here. Check in when it helps, skip when it does not, and remove anything you would rather not keep.') }}
        </p>
    </section>
</x-slot:aside>

<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Check-ins and reflections') }}</h1>
        <p class="mt-1 flex items-center gap-1.5 text-sm text-ink-muted"><x-bu::icon name="lock" class="size-3.5" /> {{ __('Only you can see this page.') }}</p>
    </div>

    <div class="space-y-6 px-3 sm:px-0">
        <section aria-labelledby="journal-settings" class="rounded-card border border-line/80 bg-surface px-4 py-2 sm:px-5">
            <h2 id="journal-settings" class="sr-only">{{ __('What Home offers you') }}</h2>
            <div class="divide-y divide-line/60">
                <x-bu::switch id="setting-check-in" model="checkInCard" :label="__('Daily check-in')"
                                 :hint="__('A private “Checking In With Yourself” at the top of Home. Skipping a day is always fine.')" />
                <x-bu::switch id="setting-reflection" model="weeklyReflection" :label="__('Weekly reflection')"
                                 :hint="__('One gentle question on the weekend, about the week behind you.')" />
            </div>
        </section>

        <section aria-labelledby="journal-check-ins" class="space-y-2.5">
            <div class="flex items-center justify-between gap-3 px-1">
                <h2 id="journal-check-ins" class="text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('Check-ins') }}</h2>
                <div role="group" aria-label="{{ __('Check-in view') }}" class="inline-flex rounded-full border border-line bg-surface p-1">
                    <button type="button" wire:click="$set('calendarView', false)" aria-pressed="{{ $calendarView ? 'false' : 'true' }}"
                            @class(['inline-flex min-h-9 items-center gap-1.5 rounded-full px-3 text-sm font-medium', 'bg-calm-soft/70 text-calm-text' => ! $calendarView, 'text-ink-muted hover:text-ink' => $calendarView])>
                        <x-bu::icon name="list" class="size-4" /> {{ __('List') }}
                    </button>
                    <button type="button" wire:click="$set('calendarView', true)" aria-pressed="{{ $calendarView ? 'true' : 'false' }}"
                            @class(['inline-flex min-h-9 items-center gap-1.5 rounded-full px-3 text-sm font-medium', 'bg-calm-soft/70 text-calm-text' => $calendarView, 'text-ink-muted hover:text-ink' => ! $calendarView])>
                        <x-filament::icon icon="heroicon-o-calendar-days" class="size-4" /> {{ __('Calendar') }}
                    </button>
                </div>
            </div>

            @if ($calendarView)
                <div class="rounded-card border border-line/70 bg-surface px-3 py-4 sm:px-5">
                    <div class="flex items-center justify-between gap-3">
                        <button type="button" wire:click="previousMonth" wire:loading.attr="disabled" aria-label="{{ __('Previous month') }}"
                                class="inline-flex size-10 items-center justify-center rounded-full text-ink-muted hover:bg-surface-sunken/70 hover:text-ink disabled:opacity-40">
                            <x-filament::icon icon="heroicon-o-chevron-left" class="size-4" />
                        </button>
                        <h3 class="font-display text-lg font-medium text-ink" aria-live="polite">{{ $calendarMonthDate->translatedFormat('F Y') }}</h3>
                        <button type="button" wire:click="nextMonth" wire:loading.attr="disabled" aria-label="{{ __('Next month') }}"
                                class="inline-flex size-10 items-center justify-center rounded-full text-ink-muted hover:bg-surface-sunken/70 hover:text-ink disabled:opacity-40">
                            <x-filament::icon icon="heroicon-o-chevron-right" class="size-4" />
                        </button>
                    </div>
                    <div class="mt-2 grid grid-cols-7 gap-0 text-center sm:gap-1">
                        @foreach ($calendarWeekdays as $weekday)
                            <span wire:key="weekday-{{ $weekday->dayOfWeek }}" class="py-2 text-xs font-medium text-ink-faint" aria-label="{{ $weekday->translatedFormat('l') }}">{{ $weekday->isoFormat('dd') }}</span>
                        @endforeach
                        @foreach ($calendarDays as $day)
                            @php($entry = $calendarEntries->get($day->toDateString()))
                            @if ($day->month !== $calendarMonthDate->month)
                                <span wire:key="day-{{ $day->toDateString() }}" aria-hidden="true"></span>
                            @elseif ($entry)
                                <button type="button" wire:key="day-{{ $day->toDateString() }}" wire:click="selectCheckIn({{ $entry->getKey() }})"
                                        aria-label="{{ __(':date: :feeling', ['date' => $day->translatedFormat('l, j F Y'), 'feeling' => $entry->feeling->label()]) }}"
                                        aria-pressed="{{ $selectedCheckIn === $entry->getKey() ? 'true' : 'false' }}"
                                        @class(['mx-auto inline-flex size-9 items-center justify-center rounded-full text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-calm/40 focus-visible:outline-none sm:size-10', $entry->feeling->tint(), 'ring-2 ring-calm' => $selectedCheckIn === $entry->getKey()])>
                                    {{ $day->day }}
                                </button>
                            @else
                                <span wire:key="day-{{ $day->toDateString() }}" class="mx-auto inline-flex size-9 items-center justify-center text-sm text-ink-faint sm:size-10">{{ $day->day }}</span>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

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
                            <x-bu::icon name="trash" class="size-4" /><span class="sr-only">{{ __('Remove this check-in') }}</span>
                        </button>
                        <span x-cloak x-show="confirming" class="inline-flex items-center gap-1 text-sm">
                            <button type="button" x-on:click="confirming = false" class="rounded-full px-2.5 py-1 text-ink-muted hover:bg-surface-sunken/70">{{ __('Keep') }}</button>
                            <button type="button" wire:click="forgetCheckIn({{ $checkIn->getKey() }})" class="rounded-full px-2.5 py-1 text-warm-text hover:bg-warm-soft/60">{{ __('Remove') }}</button>
                        </span>
                    </div>
                </article>
            @empty
                <p class="px-1 text-[0.95rem] text-ink-muted">
                    @if ($calendarView)
                        {{ $calendarEntries->isEmpty() ? __('No check-ins this month.') : __('Choose a day to see your check-in.') }}
                    @else
                        {{ __('No check-ins yet. When you answer “Checking In With Yourself” on Home, it is kept here.') }}
                    @endif
                </p>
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
                                <x-bu::icon name="trash" class="size-4" /><span class="sr-only">{{ __('Remove this reflection') }}</span>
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

@props(['steps', 'support' => true])
@php
    $done = collect($steps)->where('done', true)->count();
    $total = count($steps);
@endphp
{{-- A gentle checklist for a member's first days. Dismissible; gone once everything is done. --}}
<section {{ $attributes->class('animate-settle relative overflow-hidden rounded-card border border-line bg-surface shadow-soft') }} aria-labelledby="first-week-heading">
    <div class="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-calm via-bu-gold to-warm" aria-hidden="true"></div>
    <div class="flex items-start justify-between gap-3 px-5 pt-5 pb-1 sm:px-6">
        <div>
            <h2 id="first-week-heading" class="font-display text-lg font-medium text-ink">{{ __('Settling in') }}</h2>
            <p class="mt-0.5 text-sm text-ink-muted">{{ __(':done of :total done. No rush.', ['done' => $done, 'total' => $total]) }}</p>
        </div>
        <button type="button" wire:click="dismissFirstWeek"
                class="-mt-1 -mr-2 inline-flex size-9 items-center justify-center rounded-full text-ink-faint transition-colors hover:bg-surface-sunken/70 hover:text-ink">
            <x-coven::icon name="x" class="size-4" />
            <span class="sr-only">{{ __('Hide this') }}</span>
        </button>
    </div>
    <ol class="px-3 pt-2 pb-3 sm:px-4">
        @foreach ($steps as $step)
            @php
                $rowClasses = 'flex w-full items-center gap-3.5 rounded-2xl px-2 py-2.5 text-left transition-colors duration-200';
            @endphp
            <li>
                @if ($step['done'])
                    <div class="{{ $rowClasses }}">
                        <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-calm-text text-on-ink"><x-coven::icon name="check" class="size-4" /></span>
                        <span class="min-w-0 text-[0.95rem] text-ink-muted line-through decoration-line-strong">{{ $step['label'] }}</span>
                        <span class="sr-only">{{ __('Done') }}</span>
                    </div>
                @elseif ($step['compose'])
                    <button type="button" x-data x-on:click="window.dispatchEvent(new CustomEvent('coven-compose'))" class="{{ $rowClasses }} group hover:bg-surface-sunken/60">
                        <span class="size-7 shrink-0 rounded-full border-2 border-dashed border-line-strong transition-colors group-hover:border-calm" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[0.95rem] font-medium text-ink">{{ $step['label'] }}</span>
                            <span class="block text-sm text-ink-muted">{{ $step['hint'] }}</span>
                        </span>
                        <x-coven::icon name="arrow-right" class="size-4 text-ink-faint transition-transform group-hover:translate-x-0.5 group-hover:text-ink" />
                    </button>
                @else
                    <a href="{{ $step['url'] }}" @if (str_starts_with((string) $step['url'], url('/groups')) || str_starts_with((string) $step['url'], url('/@'))) wire:navigate @endif class="{{ $rowClasses }} group hover:bg-surface-sunken/60">
                        <span class="size-7 shrink-0 rounded-full border-2 border-dashed border-line-strong transition-colors group-hover:border-calm" aria-hidden="true"></span>
                        <div class="min-w-0 flex-1">
                            <div class="text-[0.95rem] font-medium text-ink">{{ $step['label'] }}</div>
                            <div class="text-sm text-ink-muted">{{ $step['hint'] }}</div>
                        </div>
                        <x-coven::icon name="arrow-right" class="size-4 text-ink-faint transition-transform group-hover:translate-x-0.5 group-hover:text-ink" />
                    </a>
                @endif
            </li>
        @endforeach
    </ol>
    {{-- Left out on a heavy check-in day: the check-in card offers support then, once is enough. --}}
    @if ($support)
    <p class="border-t border-line/70 px-6 py-3 text-sm text-ink-muted">
        <x-coven::icon name="life-buoy" class="mr-1 inline size-4 align-[-3px] text-warm-text" />
        {{ __('Having a hard time?') }}
        <a href="{{ route('coven.support') }}" class="font-medium text-warm-text underline-offset-4 hover:underline">{{ __('Support is always here') }}</a>.
    </p>
    @endif
</section>

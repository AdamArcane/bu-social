@props(['variant' => 'rail'])
{{--
    Opens the composer. On the home feed it focuses the composer in place; anywhere
    else it goes home and asks the composer to focus on arrival.
--}}
@php
    $onHome = request()->routeIs('coven.home');
    $classes = $variant === 'tab'
        ? 'flex min-w-16 items-center justify-center'
        : 'mt-6 inline-flex items-center justify-center gap-2 rounded-full bg-action px-5 py-3 text-sm font-medium text-on-ink shadow-soft transition duration-200 hover:bg-action-hover active:scale-[0.98]';
@endphp
@if ($onHome)
    <button type="button" x-data x-on:click="window.dispatchEvent(new CustomEvent('coven-compose'))" {{ $attributes->class($classes) }}>
@else
    <a href="{{ route('coven.home', ['compose' => 1]) }}" wire:navigate {{ $attributes->class($classes) }}>
@endif
    @if ($variant === 'tab')
        <span class="inline-flex size-12 -translate-y-3 items-center justify-center rounded-full bg-action text-on-ink shadow-lift ring-4 ring-canvas transition duration-200 active:scale-95">
            <x-coven::icon name="pen" class="size-5" />
        </span>
        <span class="sr-only">{{ __('Share something') }}</span>
    @else
        <x-coven::icon name="pen" class="size-4" /> {{ __('Share something') }}
    @endif
@if ($onHome)
    </button>
@else
    </a>
@endif

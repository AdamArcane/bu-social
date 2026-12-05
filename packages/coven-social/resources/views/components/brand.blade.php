{{-- Wordmark. The name is a working title, read from config('coven.brand.name'). --}}
<a href="{{ route('coven.home') }}" wire:navigate {{ $attributes->class('group inline-flex items-center gap-2.5 rounded-full focus-visible:outline-offset-4') }}>
    <svg viewBox="0 0 32 32" class="size-8 shrink-0" aria-hidden="true">
        <circle cx="16" cy="16" r="15" class="fill-deep-sea"/>
        <path d="M6 19.5c3.2-2.4 6.4-2.4 9.6 0s6.4 2.4 9.6 0" class="stroke-sea-glass" stroke-width="2" fill="none" stroke-linecap="round"/>
        <path d="M8 23.5c2.7-1.8 5.3-1.8 8 0s5.3 1.8 8 0" class="stroke-sand" stroke-width="1.6" fill="none" stroke-linecap="round" opacity=".7"/>
        <circle cx="20.5" cy="11" r="3.2" class="fill-terracotta"/>
    </svg>
    <span class="font-display text-[1.35rem] leading-none font-medium tracking-[-0.01em] text-ink">{{ config('coven.brand.name') }}</span>
</a>

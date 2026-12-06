{{-- Wordmark. The name is a working title, read from config('coven.brand.name'). --}}
<a href="{{ route('coven.home') }}" wire:navigate {{ $attributes->class('group inline-flex items-center gap-2.5 rounded-full focus-visible:outline-offset-4') }}>
    <x-coven::mark />
    <span class="font-display text-[1.35rem] leading-none font-medium tracking-[-0.01em] text-ink">{{ config('coven.brand.name') }}</span>
</a>

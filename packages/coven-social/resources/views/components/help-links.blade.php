{{-- Quiet footer links to the guidelines and support, for the companion column. --}}
<nav {{ $attributes->class('flex flex-wrap items-center gap-x-4 gap-y-1 px-2 text-sm text-ink-muted') }} aria-label="{{ __('Help') }}">
    <a href="{{ route('coven.guidelines') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-ink">
        <x-coven::icon name="book-open" class="size-4" /> {{ __('Guidelines') }}
    </a>
    <a href="{{ route('coven.support') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-warm-text">
        <x-coven::icon name="life-buoy" class="size-4" /> {{ __('Support') }}
    </a>
    @if (\Coven\Social\Donations\Donations::enabled())
        <a href="{{ route('coven.support-us') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-calm-text">
            <x-coven::icon name="heart" class="size-4" /> {{ __('Keep :brand running', ['brand' => config('coven.brand.name')]) }}
        </a>
    @endif
</nav>

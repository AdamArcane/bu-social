{{-- Quiet footer links to the guidelines and support, for the companion column. --}}
<nav {{ $attributes->class('flex flex-wrap items-center gap-x-4 gap-y-1 px-2 text-sm text-ink-muted') }} aria-label="{{ __('Help') }}">
    <a href="{{ route('bu.guidelines') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-ink">
        <x-bu::icon name="book-open" class="size-4" /> {{ __('Guidelines') }}
    </a>
    <a href="{{ route('bu.support') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-warm-text">
        <x-bu::icon name="life-buoy" class="size-4" /> {{ __('Support') }}
    </a>
    <a href="{{ route('bu.terms') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-ink">
        <x-bu::icon name="file-text" class="size-4" /> {{ __('Terms') }}
    </a>
    <a href="{{ route('bu.privacy-policy') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-ink">
        <x-bu::icon name="lock" class="size-4" /> {{ __('Privacy Policy') }}
    </a>
    <a href="{{ route('bu.child-safety') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-ink">
        <x-bu::icon name="shield" class="size-4" /> {{ __('Child safety') }}
    </a>
    <a href="{{ route('bu.contact') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-ink">
        <x-bu::icon name="mail" class="size-4" /> {{ __('Contact') }}
    </a>
    @if (\bu\Social\Donations\Donations::enabled())
        <a href="{{ route('bu.support-us') }}" class="inline-flex items-center gap-1.5 transition-colors hover:text-calm-text">
            <x-bu::icon name="heart" class="size-4" /> {{ __('Keep :brand running', ['brand' => config('bu.brand.name')]) }}
        </a>
    @endif
</nav>

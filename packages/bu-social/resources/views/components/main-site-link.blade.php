{{-- The signed-in footer: one way back to the site this community belongs to. Blank config drops it. --}}
@php
    $name = (string) config('bu.brand.parent.name');
    $url = (string) config('bu.brand.parent.url');
@endphp
@if (auth()->check() && $name !== '' && $url !== '')
    <footer {{ $attributes->class('px-2 text-sm') }}>
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-8 items-center gap-1.5 text-ink-muted transition-colors hover:text-ink">
            <x-bu::icon name="arrow-left" class="size-4" /> {{ __('Back to :site', ['site' => $name]) }}
        </a>
    </footer>
@endif

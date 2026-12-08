@props(['embed', 'thumbnail' => null])
@php
    /** @var \bu\Social\Embeds\Embed $embed */
    $name = $embed->name();
@endphp
{{-- A video from another site. No player is on the page until the member presses play, and the picture
     is our own copy, so seeing this reaches nobody but us. The player is made by buVideo (bu.js). --}}
<figure {{ $attributes->class('overflow-hidden rounded-2xl border border-line/70 bg-surface-sunken/50') }}>
    <div wire:ignore x-data="buVideo(@js($embed->playerUrl()), @js(__('Video from :platform', ['platform' => $name])))"
         class="relative aspect-video w-full bg-surface-sunken">
        <button type="button" x-on:click="play()" aria-label="{{ __('Play video from :platform', ['platform' => $name]) }}"
                class="group absolute inset-0 flex cursor-pointer items-center justify-center overflow-hidden focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-calm">
            @if ($thumbnail)
                <img src="{{ $thumbnail }}" alt="" loading="lazy" decoding="async"
                     class="absolute inset-0 size-full object-cover transition-transform duration-500 ease-[var(--ease-calm)] group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100">
                <span class="absolute inset-0 bg-gradient-to-t from-black/30 to-transparent" aria-hidden="true"></span>
            @else
                <span class="absolute inset-0 bg-gradient-to-br from-calm-soft/70 to-surface-sunken" aria-hidden="true"></span>
                <span class="absolute bottom-3 left-4 inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted"><x-bu::icon name="video" class="size-4" /> {{ $name }}</span>
            @endif
            <span class="relative inline-flex size-14 items-center justify-center rounded-full bg-ink/75 text-on-ink shadow-lift backdrop-blur transition duration-200 group-hover:scale-105 group-hover:bg-ink/85 group-active:scale-95 motion-reduce:transition-none sm:size-16">
                <x-bu::icon name="play" class="ml-0.5 size-6 fill-current sm:size-7" />
            </span>
        </button>
    </div>
    <figcaption class="flex items-start gap-2 border-t border-line/70 px-3.5 py-2.5 text-xs leading-snug text-ink-muted">
        <x-bu::icon name="shield" class="mt-px size-3.5 shrink-0 text-calm-text" />
        <div class="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
            <span>{{ __('Plays from :platform. Nothing loads from :platform until you press play. Opening it there leaves BeU Social.', ['platform' => $name]) }}</span>
            <a href="{{ $embed->canonicalUrl() }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex shrink-0 items-center gap-1 self-start font-medium text-calm-text underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-calm sm:self-auto">
                {{ __('Open on :platform', ['platform' => $name]) }}<x-bu::icon name="external" class="size-3" />
                <span class="sr-only">{{ __('(opens in a new tab)') }}</span>
            </a>
        </div>
    </figcaption>
</figure>

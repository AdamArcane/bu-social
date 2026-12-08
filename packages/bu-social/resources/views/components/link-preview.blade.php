@props(['card', 'image' => null])
<a href="{{ $card['url'] }}" target="_blank" rel="nofollow noopener noreferrer ugc"
   {{ $attributes->class('group block overflow-hidden rounded-2xl border border-line/70 bg-surface-sunken/50 transition-colors hover:border-calm focus-visible:outline-2 focus-visible:outline-calm') }}>
    @if ($image)
        <img src="{{ $image }}" alt="" loading="lazy" decoding="async" class="aspect-video w-full object-cover">
    @endif
    <div class="px-3.5 py-3">
        <p class="truncate text-xs text-ink-muted">{{ parse_url($card['url'], PHP_URL_HOST) }}</p>
        <p class="mt-1 line-clamp-2 break-words text-sm font-semibold text-ink group-hover:text-calm-text">{{ $card['title'] }}</p>
        @if ($card['description'])
            <p class="mt-1 line-clamp-2 break-words text-sm text-ink-muted">{{ $card['description'] }}</p>
        @endif
    </div>
</a>

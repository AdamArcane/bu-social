@props(['name', 'url' => null, 'initials' => null, 'size' => 'md'])
@php
    $sizes = ['sm' => 'size-8 text-xs', 'md' => 'size-10 text-sm', 'lg' => 'size-12 text-base'];
    // A stable, calm tint per person so initials avatars are told apart at a glance.
    $tints = ['bg-calm-soft text-calm-text', 'bg-warm-soft text-warm-text', 'bg-surface-sunken text-ink-muted'];
    $tint = $tints[crc32((string) $name) % count($tints)];
    if ($initials === null) {
        $words = preg_split('/\s+/', trim((string) $name)) ?: [];
        $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }
@endphp
@if ($url)
    {{-- A photo that fails to load falls back to initials rather than a broken-image icon. --}}
    <span x-data="{ broken: false }" x-init="$nextTick(() => { if ($refs.photo.complete && $refs.photo.naturalWidth === 0) broken = true })" class="contents">
        <img x-ref="photo" x-show="! broken" x-on:error="broken = true" src="{{ $url }}" alt="" loading="lazy" decoding="async" {{ $attributes->class([$sizes[$size], 'rounded-full object-cover ring-1 ring-line']) }}>
        <span x-cloak x-show="broken" aria-hidden="true" {{ $attributes->class([$sizes[$size], $tint, 'inline-flex items-center justify-center rounded-full font-semibold tracking-wide select-none']) }}>{{ $initials }}</span>
    </span>
@else
    <span aria-hidden="true" {{ $attributes->class([$sizes[$size], $tint, 'inline-flex items-center justify-center rounded-full font-semibold tracking-wide select-none']) }}>{{ $initials }}</span>
@endif

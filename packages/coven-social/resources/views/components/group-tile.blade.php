@props(['style', 'glyph' => 'size-5'])
{{-- A group's icon: its uploaded image when it has one, otherwise the tinted glyph. Size and rounding come from the caller's classes. --}}
<span {{ $attributes->class(['inline-flex shrink-0 items-center justify-center overflow-hidden', $style['image'] ? 'bg-surface-sunken' : $style['tint']]) }}>
    @if ($style['image'])
        <img src="{{ $style['image'] }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
    @else
        <x-coven::icon :name="$style['icon']" :class="$glyph" />
    @endif
</span>

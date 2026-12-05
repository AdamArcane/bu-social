@props(['icon', 'heading', 'description'])

<div {{ $attributes->class('coven-empty') }}>
    <span class="coven-icon-tile"><x-filament::icon :icon="$icon" aria-hidden="true" /></span>
    <p class="coven-empty-title">{{ $heading }}</p>
    <p class="coven-muted">{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div>{{ $slot }}</div>
    @endif
</div>

@props(['icon', 'heading', 'description'])

<div {{ $attributes->class('bu-empty') }}>
    <span class="bu-icon-tile"><x-filament::icon :icon="$icon" aria-hidden="true" /></span>
    <p class="bu-empty-title">{{ $heading }}</p>
    <p class="bu-muted">{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div>{{ $slot }}</div>
    @endif
</div>

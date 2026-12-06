@props(['model', 'label', 'hint' => null, 'id'])
{{-- An on/off setting bound to a live Livewire property. --}}
<label for="{{ $id }}" class="flex cursor-pointer items-start justify-between gap-4 py-3">
    <span>
        <span class="block text-[0.95rem] font-medium text-ink">{{ $label }}</span>
        @if ($hint)
            <span class="mt-0.5 block text-sm leading-snug text-ink-muted">{{ $hint }}</span>
        @endif
    </span>
    <span class="relative mt-0.5 inline-flex shrink-0">
        <input id="{{ $id }}" type="checkbox" role="switch" wire:model.live="{{ $model }}" class="peer sr-only">
        <span class="h-6 w-11 rounded-full bg-line-strong/70 transition-colors duration-300 peer-checked:bg-calm peer-focus-visible:ring-2 peer-focus-visible:ring-calm/40 peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-surface" aria-hidden="true"></span>
        <span class="absolute top-0.5 left-0.5 size-5 rounded-full bg-surface shadow-soft transition-transform duration-300 ease-[var(--ease-calm)] peer-checked:translate-x-5" aria-hidden="true"></span>
    </span>
</label>

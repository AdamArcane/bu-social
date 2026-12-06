@props(['id' => null, 'maxWidth' => null])

<x-modal :id="$id" :maxWidth="$maxWidth" {{ $attributes }}>
    <div class="px-6 py-4">
        <div class="font-display text-xl font-medium tracking-tight text-ink">
            {{ $title }}
        </div>

        <div class="mt-4 text-sm text-ink-muted">
            {{ $content }}
        </div>
    </div>

    <div class="flex flex-row justify-end px-6 py-4 gap-3 border-t border-line/70 bg-surface-sunken/40 text-end">
        {{ $footer }}
    </div>
</x-modal>

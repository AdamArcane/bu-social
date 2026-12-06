<div class="flex items-start justify-between gap-4 px-1">
    <div>
        <h2 class="font-display text-xl font-medium tracking-tight text-ink">{{ $title }}</h2>
        <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ $description }}</p>
    </div>

    @isset($aside)
        <div class="shrink-0">{{ $aside }}</div>
    @endisset
</div>

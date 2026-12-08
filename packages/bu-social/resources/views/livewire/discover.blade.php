<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Discover') }}</h1>
        <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">{{ __('Projects from the same family as :brand, if you would like to see more.', ['brand' => config('bu.brand.name')]) }}</p>
    </div>

    <div class="grid gap-3 px-3 sm:grid-cols-2 sm:px-0">
        @forelse ($campaigns as $campaign)
            <x-bu::discover-card :campaign="$campaign" wire:key="campaign-{{ $campaign->id }}" />
        @empty
            <p class="rounded-card border border-dashed border-line-strong/70 px-6 py-14 text-center text-sm text-ink-muted sm:col-span-2">{{ __('Nothing to show right now. Check back soon.') }}</p>
        @endforelse
    </div>
</div>

<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Preview') }}</h1>
        <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">
            {{ __(':name is :status. This is what members see, in the sidebar on large screens and on the Discover page. Nothing here is live until it is active and inside its dates.', ['name' => $campaign->name, 'status' => strtolower($campaign->status()->label())]) }}
        </p>
    </div>

    <div class="space-y-6 px-3 sm:px-0">
        <div>
            <h2 class="mb-2 text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('In the sidebar') }}</h2>
            <x-bu::discover-card :campaign="$campaign" preview class="w-72 max-w-full" />
        </div>
        <div>
            <h2 class="mb-2 text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('On the Discover page') }}</h2>
            <x-bu::discover-card :campaign="$campaign" preview class="max-w-md" />
        </div>
    </div>
</div>

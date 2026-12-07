<div>
    <div class="px-4 pt-5 sm:px-0 lg:pt-8">
        <a href="{{ route('bu.post', ['post' => $post]) }}" wire:navigate
           class="-ml-2 inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
            <x-bu::icon name="arrow-left" class="size-4" /> {{ __('Back to post') }}
        </a>
        <h1 class="mt-3 font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Edit post') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Changes replace what you wrote before. No one is notified, and the post will say it was edited.') }}</p>
    </div>

    <div class="px-3 pt-4 sm:px-0">
        @livewire('bu::composer', ['post' => $post])
    </div>
</div>

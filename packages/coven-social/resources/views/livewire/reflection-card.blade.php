<div>
    @if ($offered)
        @if ($saved)
            <section aria-label="{{ __('Your reflection this week') }}" class="animate-settle rounded-card border border-line/80 bg-surface px-4 py-3.5 sm:px-5">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <x-coven::icon name="notebook" class="size-4 text-calm-text" />
                    <p class="min-w-0 flex-1 text-[0.95rem] text-ink-muted">{{ __('Saved to your reflections. Was someone part of your week?') }}</p>
                    <a href="{{ route('coven.people') }}" wire:navigate
                       class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-line px-3.5 py-1.5 text-sm text-ink-muted transition-colors duration-200 hover:border-warm hover:bg-warm-soft/50 hover:text-warm-text">
                        <x-coven::icon name="feather" class="size-4" /> {{ __('Send a kind word') }}
                    </a>
                    <button type="button" wire:click="skipThisWeek" class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium text-ink-faint transition-colors hover:bg-surface-sunken/70 hover:text-ink-muted">{{ __('Hide') }}</button>
                </div>
            </section>
        @else
            <section aria-labelledby="reflection-title"
                     class="animate-settle rounded-card border border-line/80 bg-gradient-to-br from-surface via-surface to-warm-soft/40 px-4 py-4 sm:px-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[0.7rem] font-medium tracking-[0.08em] text-warm-text uppercase">{{ __('Looking back on the week') }}</p>
                        <h2 id="reflection-title" class="mt-1 font-display text-lg leading-snug font-medium text-ink">{{ $prompt }}</h2>
                    </div>
                    <button type="button" wire:click="skipThisWeek" class="-mt-1 -mr-1.5 shrink-0 rounded-full px-2.5 py-1 text-xs font-medium text-ink-faint transition-colors hover:bg-surface-sunken/70 hover:text-ink-muted">{{ __('Skip this week') }}</button>
                </div>
                <form wire:submit="save" class="mt-3 space-y-2.5">
                    <label for="reflection-body" class="sr-only">{{ $prompt }}</label>
                    <textarea id="reflection-body" wire:model="body" rows="3" maxlength="2000"
                              placeholder="{{ __('A line or two is plenty.') }}"
                              @error('body') aria-invalid="true" aria-describedby="reflection-error" @enderror
                              class="block w-full resize-none rounded-xl border border-line bg-surface px-3 py-2 text-[0.98rem] leading-relaxed text-ink placeholder:text-ink-faint focus:border-warm focus:ring-2 focus:ring-warm/20 focus:outline-none"></textarea>
                    @error('body') <p id="reflection-error" role="alert" class="text-sm text-warm-text">{{ $message }}</p> @enderror
                    <div class="flex items-center justify-between gap-2">
                        <p class="flex items-center gap-1.5 text-xs text-ink-muted"><x-coven::icon name="lock" class="size-3" /> {{ __('Private. Kept in your reflections.') }}</p>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                                class="inline-flex items-center gap-2 rounded-full bg-action px-5 py-1.5 text-sm font-medium text-on-ink transition-colors duration-200 hover:bg-action-hover disabled:opacity-60">
                            <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="save" />
                            {{ __('Save') }}
                        </button>
                    </div>
                </form>
            </section>
        @endif
    @endif
</div>

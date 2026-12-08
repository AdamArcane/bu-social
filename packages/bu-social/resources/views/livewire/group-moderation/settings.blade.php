<section aria-labelledby="search-heading" class="mb-4 rounded-card border border-line/80 bg-surface p-4 sm:p-5">
    <h2 id="search-heading" class="font-display text-lg font-medium text-ink">{{ __('Search') }}</h2>
    @if ($isPrivate)
        <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ __('This group is private, so only its members and site administrators ever find it in search.') }}</p>
    @else
        <x-bu::switch id="group-listed" model="listedInSearch" :label="__('Show in search')"
                      :hint="__('When off, only members find this group by searching. It is still on the groups page, and anyone with the link can open it.')" />
    @endif
</section>

<section aria-labelledby="cover-heading" class="space-y-4 rounded-card border border-line/80 bg-surface p-4 sm:p-5">
    <div>
        <h2 id="cover-heading" class="font-display text-lg font-medium text-ink">{{ __('Cover photo') }}</h2>
        <p class="mt-1 text-sm leading-relaxed text-ink-muted">
            {{ __('A wide photo across the top of the group. It is cropped to a 3 by 1 band, so keep the subject near the middle.') }}
            @if ($isPrivate) {{ __('Only members see it, because this group is private.') }} @endif
        </p>
    </div>

    <div wire:loading.flex wire:target="coverPhoto" class="aspect-[3/1] items-center justify-center gap-2 rounded-2xl bg-surface-sunken/60 text-sm text-ink-muted">
        <x-bu::icon name="loader" class="size-4 animate-spin" /> {{ __('Adding your photo…') }}
    </div>
    <div wire:loading.remove wire:target="coverPhoto">
        @if ($coverPhoto && ! $errors->has('coverPhoto'))
            <img src="{{ $coverPhoto->temporaryUrl() }}" alt="" class="aspect-[3/1] w-full rounded-2xl border border-line/80 object-cover">
        @elseif ($cover)
            <img src="{{ $cover }}" alt="" class="aspect-[3/1] w-full rounded-2xl border border-line/80 object-cover">
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <label class="cs-btn cs-btn--ghost cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-calm-text">
            <x-bu::icon name="image" class="size-4" />
            <span>{{ $hasCover ? __('Choose a different photo') : __('Choose a photo') }}</span>
            <input type="file" wire:model="coverPhoto" accept="image/jpeg,image/png,image/webp" class="sr-only">
        </label>
        <span class="text-xs text-ink-faint">{{ __('JPEG, PNG or WebP, at least :width pixels wide, up to 5 MB.', ['width' => \bu\Social\Support\GroupCover::MIN_WIDTH]) }}</span>
    </div>
    @error('coverPhoto') <p role="alert" class="text-sm text-warm-text">{{ $message }}</p> @enderror
{{-- 
    <div class="space-y-1.5">
        <label for="cover-alt" class="block text-xs font-medium text-ink-muted">{{ __('Describe the photo') }} <span class="font-normal text-ink-faint">{{ __('for people who use screen readers') }}</span></label>
        <input id="cover-alt" wire:model="coverAlt" maxlength="500" placeholder="{{ __('e.g. A long wooden table set for supper') }}"
               @error('coverAlt') aria-invalid="true" aria-describedby="cover-alt-error" @enderror
               class="w-full rounded-xl border border-line bg-canvas/50 px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-calm focus:ring-2 focus:ring-calm/25 focus:outline-none">
        @error('coverAlt') <p id="cover-alt-error" role="alert" class="text-sm text-warm-text">{{ $message }}</p> @enderror
    </div> --}}

    <div class="flex flex-wrap items-center justify-between gap-2">
        <button type="button" wire:click="saveCover" wire:loading.attr="disabled" wire:target="saveCover,coverPhoto" class="cs-btn cs-btn--primary">
            <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="saveCover" />
            {{ __('Save cover') }}
        </button>
        @if ($hasCover)
            <button type="button" wire:click="removeCover" wire:confirm="{{ __('Remove the cover photo?') }}" wire:loading.attr="disabled" class="cs-btn cs-btn--ghost">
                <x-bu::icon name="trash" class="size-4" /> {{ __('Remove cover') }}
            </button>
        @endif
    </div>
</section>

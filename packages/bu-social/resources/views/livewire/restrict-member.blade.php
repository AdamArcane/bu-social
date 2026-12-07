@php($uid = 'restrict-'.$this->getId())
<form wire:submit="restrict" class="space-y-4">
    <fieldset>
        <legend class="cs-label">{{ __('What would you like to do?') }}</legend>
        <div class="mt-1.5 grid gap-2 sm:grid-cols-2">
            @foreach ([\bu\Social\Accounts\Restriction::SUSPENSION => [__('Pause until a date'), __('Temporary. Their posts are hidden, then come back on their own.')], \bu\Social\Accounts\Restriction::BAN => [__('Close the account'), __('Stays closed until you lift it. Their posts stay hidden.')]] as $value => [$label, $hint])
                <label for="{{ $uid }}-{{ $value }}" @class([
                    'flex cursor-pointer items-start gap-3 rounded-2xl border px-3.5 py-3 transition-colors duration-200',
                    'border-warm bg-warm-soft/50' => $kind === $value,
                    'border-line hover:bg-surface-sunken/60' => $kind !== $value,
                ])>
                    <input id="{{ $uid }}-{{ $value }}" type="radio" wire:model.live="kind" value="{{ $value }}" class="mt-1 accent-[var(--color-warm-text)]">
                    <span><span class="block text-sm font-medium text-ink">{{ $label }}</span><span class="mt-0.5 block text-xs leading-relaxed text-ink-muted">{{ $hint }}</span></span>
                </label>
            @endforeach
        </div>
    </fieldset>

    @if ($kind === \bu\Social\Accounts\Restriction::SUSPENSION)
        <div>
            <label for="{{ $uid }}-ends" class="cs-label">{{ __('Their account opens again on') }}</label>
            <input id="{{ $uid }}-ends" type="date" wire:model="endsOn" min="{{ $minDate }}" class="cs-input sm:max-w-56" @error('endsOn') aria-invalid="true" @enderror>
            @error('endsOn') <p role="alert" class="mt-1 text-sm text-warm-text">{{ $message }}</p> @enderror
        </div>
    @endif

    <div>
        <label for="{{ $uid }}-member" class="cs-label">{{ __('What you will tell them') }}</label>
        <textarea id="{{ $uid }}-member" wire:model="memberReason" rows="3" maxlength="{{ \bu\Social\Accounts\RestrictionTerms::MEMBER_MAX }}" class="cs-input resize-none leading-relaxed"
                  placeholder="{{ __('Kindly say what did not fit. They will read this, so please be gentle.') }}" @error('memberReason') aria-invalid="true" @enderror></textarea>
        @error('memberReason') <p role="alert" class="mt-1 text-sm text-warm-text">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="{{ $uid }}-private" class="cs-label">{{ __('A note for the record') }}</label>
        <textarea id="{{ $uid }}-private" wire:model="privateReason" rows="2" maxlength="{{ \bu\Social\Accounts\RestrictionTerms::PRIVATE_MAX }}" class="cs-input resize-none leading-relaxed"
                  placeholder="{{ __('What you saw and why. Only moderators will read this.') }}" @error('privateReason') aria-invalid="true" @enderror></textarea>
        @error('privateReason') <p role="alert" class="mt-1 text-sm text-warm-text">{{ $message }}</p> @enderror
    </div>

    <p class="text-xs leading-relaxed text-ink-muted">{{ __('They are signed out everywhere and told by email, with a link to appeal. Nothing they posted is deleted.') }}</p>

    <div class="flex items-center justify-end gap-2">
        <button type="submit" wire:loading.attr="disabled" wire:target="restrict" class="cs-btn cs-btn--danger">
            <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="restrict" />
            <x-bu::icon name="ban" class="size-4" wire:loading.remove wire:target="restrict" />
            {{ $kind === \bu\Social\Accounts\Restriction::BAN ? __('Close account') : __('Pause account') }}
        </button>
    </div>
</form>

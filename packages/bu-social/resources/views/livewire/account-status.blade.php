@php
    $isBan = $restriction->isBan();
    $endsOn = $restriction->ends_at?->isoFormat('LL');
    $waiting = $appeal?->isOpen();
@endphp
<article class="animate-settle">
    <header>
        <p class="text-sm font-medium text-calm-text">{{ config('bu.brand.name') }}</p>
        <h1 class="mt-2 font-display text-[2.2rem] leading-[1.1] font-medium tracking-[-0.02em] text-ink sm:text-[2.75rem]">
            {{ $isBan ? __('Your account is closed') : __('Your account is paused') }}
        </h1>
        <p class="mt-4 max-w-xl text-[1.05rem] leading-relaxed text-ink-muted">
            @if ($isBan)
                {{ __('Hi :name. We would rather you stayed. Here is what happened, and how to talk to us.', ['name' => $firstName]) }}
            @elseif ($endsOn)
                {{ __('Hi :name. We would rather you stayed. Your account is paused until :date, and everything you posted is hidden, not deleted.', ['name' => $firstName, 'date' => $endsOn]) }}
            @else
                {{ __('Hi :name. We would rather you stayed. Your account is paused until a moderator opens it again, and everything you posted is hidden, not deleted.', ['name' => $firstName]) }}
            @endif
        </p>
    </header>

    <div class="mt-9 space-y-5">
        <section class="rounded-card border border-line/80 bg-surface px-5 py-5 sm:px-7" aria-labelledby="told-us">
            <h2 id="told-us" class="font-display text-xl font-medium text-ink">{{ __('What a moderator told us') }}</h2>
            <blockquote class="mt-3 border-l-2 border-sand pl-4 text-[1.02rem] leading-relaxed whitespace-pre-line text-ink">{{ $restriction->reason_member }}</blockquote>
            <p class="mt-4 text-sm leading-relaxed text-ink-muted">
                @if ($isBan)
                    {{ __('This does not end by itself. Your posts stay hidden, and nothing has been deleted. If you think we got it wrong, or things have changed, tell us below.') }}
                @elseif ($endsOn)
                    {{ __('On :date your account opens again by itself, your posts come back, and we will email you.', ['date' => $endsOn]) }}
                @else
                    {{ __('If you think we got it wrong, or things have changed, tell us below.') }}
                @endif
            </p>
        </section>

        <section class="rounded-card border border-line/80 bg-surface px-5 py-5 sm:px-7" aria-labelledby="appeal-heading">
            <h2 id="appeal-heading" class="font-display text-xl font-medium text-ink">{{ __('Tell us your side') }}</h2>

            @if ($appeal && ! $waiting)
                <div class="mt-3 rounded-2xl border border-line/70 bg-canvas/60 px-4 py-3">
                    <p class="text-sm font-medium text-ink">{{ __('We looked again on :date, and our decision stands.', ['date' => $appeal->decided_at?->isoFormat('LL')]) }}</p>
                    <p class="mt-1 text-[0.95rem] leading-relaxed whitespace-pre-line text-ink-muted">{{ $appeal->reply }}</p>
                </div>
            @endif

            @if ($waiting)
                <div class="mt-3 rounded-2xl border border-calm/40 bg-calm-soft/50 px-4 py-4">
                    <p class="flex items-center gap-2 text-sm font-medium text-calm-text">
                        <x-bu::icon name="check" class="size-4" /> {{ __('We have your appeal.') }}
                    </p>
                    <p class="mt-2 text-[0.95rem] leading-relaxed whitespace-pre-line text-ink">{{ $appeal->message }}</p>
                    <p class="mt-3 text-sm text-ink-muted">{{ __('A person reads every appeal. You will get our answer by email.') }}</p>
                </div>
            @else
                <p class="mt-2 text-[0.95rem] leading-relaxed text-ink-muted">{{ __('Say what you would like us to know. A person reads every appeal, and you will get a written answer by email.') }}</p>

                <form wire:submit="appeal" class="mt-4 space-y-3">
                    <div>
                        <label for="appeal-message" class="cs-label">{{ __('Your message') }}</label>
                        <textarea id="appeal-message" wire:model="message" rows="5" maxlength="{{ \bu\Social\Accounts\Appeals::MAX_LENGTH }}"
                                  @error('message') aria-invalid="true" aria-describedby="appeal-error" @enderror
                                  class="cs-input resize-y leading-relaxed" placeholder="{{ __('What happened from your side, and what you would do differently.') }}"></textarea>
                        @error('message') <p id="appeal-error" role="alert" class="mt-1.5 text-sm text-warm-text">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" wire:loading.attr="disabled" wire:target="appeal" class="cs-btn cs-btn--primary">
                            <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="appeal" />
                            <x-bu::icon name="send" class="size-4" wire:loading.remove wire:target="appeal" />
                            {{ __('Send appeal') }}
                        </button>
                    </div>
                </form>
            @endif

            <p class="mt-4 border-t border-line/70 pt-4 text-sm leading-relaxed text-ink-muted">
                {{ __('You can write to us at') }} <a href="mailto:{{ $email }}" class="font-medium text-calm-text underline underline-offset-4">{{ $email }}</a>{{ __(', and we will be glad to hear from you, but only an appeal sent here counts as one.') }}
                <a href="{{ route('bu.terms') }}#account-restrictions" class="font-medium text-calm-text underline underline-offset-4">{{ __('How this works') }}</a>.
            </p>
        </section>

        <details class="group rounded-card border border-line/80 bg-surface px-5 py-4 sm:px-7">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-medium text-ink-muted transition-colors hover:text-ink [&::-webkit-details-marker]:hidden">
                {{ __('Leave for good instead') }}
                <x-bu::icon name="chevron-down" class="size-4 transition-transform duration-200 group-open:rotate-180" />
            </summary>
            <form wire:submit="deleteAccount" class="mt-4 space-y-3">
                <p class="text-[0.95rem] leading-relaxed text-ink-muted">{{ __('You can delete your account whatever has happened. It removes your profile, posts, photos and messages you sent, and cannot be undone.') }}</p>
                <div>
                    <label for="delete-password" class="cs-label">{{ __('Your password') }}</label>
                    <input id="delete-password" type="password" wire:model="password" autocomplete="current-password"
                           @error('password') aria-invalid="true" aria-describedby="delete-error" @enderror class="cs-input">
                    @error('password') <p id="delete-error" role="alert" class="mt-1.5 text-sm text-warm-text">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end">
                    <button type="submit" wire:confirm="{{ __('Delete your account for good? This cannot be undone.') }}" wire:loading.attr="disabled" wire:target="deleteAccount" class="cs-btn cs-btn--danger">
                        <x-bu::icon name="trash" class="size-4" /> {{ __('Delete my account') }}
                    </button>
                </div>
            </form>
        </details>
    </div>
</article>

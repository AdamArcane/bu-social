<div>
    @if (! $hidden)
        @if ($today && ! $changing)
            {{-- Answered: one quiet line, and an offer of company on a harder day. --}}
            <section aria-label="{{ __('Your check-in today') }}"
                     class="animate-settle rounded-card border border-line/80 bg-surface px-4 py-3.5 sm:px-5">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $today->feeling->tint() }}">{{ $today->feeling->label() }}</span>
                    <p class="min-w-0 flex-1 text-[0.95rem] leading-snug text-ink-muted">{{ $today->feeling->response() }}</p>
                    <button type="button" wire:click="change" class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">{{ __('Change') }}</button>
                </div>

                @if ($today->feeling->mightWantCompany())
                    <div class="mt-3 border-t border-line/60 pt-3 sm:pl-1">
                        @if ($today->shared_publication_id)
                            <p class="flex items-center gap-2 text-sm text-calm-text">
                                <x-coven::icon name="check" class="size-4" />
                                {{ __('You asked for company. People who reply are asked to listen, not fix.') }}
                                <a href="{{ route('coven.post', ['post' => $today->shared_publication_id]) }}" wire:navigate class="font-medium underline decoration-calm/40 underline-offset-4 hover:decoration-calm">{{ __('See post') }}</a>
                            </p>
                        @else
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                <p class="min-w-0 flex-1 text-sm leading-snug text-ink-muted">
                                    {{ __('Want some company? You could let your followers know, without saying why.') }}
                                </p>
                                <button type="button" wire:click="askForCompany" wire:loading.attr="disabled" wire:target="askForCompany"
                                        class="inline-flex shrink-0 items-center gap-2 rounded-full border border-line-strong px-4 py-1.5 text-sm font-medium text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60 disabled:opacity-60">
                                    <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="askForCompany" />
                                    <x-coven::icon name="ear" class="size-4" wire:loading.remove wire:target="askForCompany" />
                                    {{ __('Ask for company') }}
                                </button>
                            </div>
                            <p class="mt-1.5 text-xs text-ink-faint">{{ __('Posts “:text” to your followers, marked “Just listening”. Your check-in stays private.', ['text' => __((string) config('coven.encouragement.company_post'))]) }}</p>
                        @endif

                        @if ($supportUrl && $today->feeling === \Coven\Social\Encouragement\Feeling::Heavy)
                            <p class="mt-2 text-sm text-ink-muted">
                                {{ __('If it feels like too much,') }}
                                <a href="{{ $supportUrl }}" wire:navigate class="font-medium text-calm-text underline decoration-calm/40 underline-offset-4 hover:decoration-calm">{{ __('support is here') }}</a>.
                            </p>
                        @endif
                    </div>
                @endif
            </section>
        @else
            {{-- Asking. Every word is a fine answer, and skipping is too. --}}
            <section aria-labelledby="check-in-title"
                     class="animate-settle rounded-card border border-line/80 bg-gradient-to-br from-surface via-surface to-calm-soft/40 px-4 py-4 sm:px-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="check-in-title" class="font-display text-lg font-medium text-ink">{{ __('How are you today?') }}</h2>
                        <p class="mt-0.5 flex items-center gap-1.5 text-xs text-ink-muted"><x-coven::icon name="lock" class="size-3" /> {{ __('Just for you. Nobody else sees this.') }}</p>
                    </div>
                    @if (! $changing)
                        <button type="button" wire:click="notToday" class="-mt-1 -mr-1.5 shrink-0 rounded-full px-2.5 py-1 text-xs font-medium text-ink-faint transition-colors hover:bg-surface-sunken/70 hover:text-ink-muted">{{ __('Not today') }}</button>
                    @endif
                </div>

                <div role="radiogroup" aria-labelledby="check-in-title" class="mt-3.5 grid grid-cols-3 gap-1.5 sm:grid-cols-6">
                    @foreach ($feelings as $option)
                        <button type="button" role="radio" wire:click="choose('{{ $option->value }}')"
                                aria-checked="{{ $feeling === $option->value ? 'true' : 'false' }}"
                                @class([
                                    'rounded-full border px-2 py-2 text-sm font-medium transition-[color,background-color,border-color,box-shadow] duration-200 active:scale-[0.97]',
                                    $option->tint().' border-transparent shadow-soft' => $feeling === $option->value,
                                    'border-line bg-surface/70 text-ink-muted hover:border-line-strong hover:text-ink' => $feeling !== $option->value,
                                ])>{{ $option->label() }}</button>
                    @endforeach
                </div>
                @error('feeling') <p role="alert" class="mt-2 text-sm text-warm-text">{{ $message }}</p> @enderror

                @if (! $feeling && ! $changing)
                    <p class="mt-3 text-xs text-ink-faint">
                        {{ __('Rather not see this?') }}
                        <button type="button" wire:click="hideCheckIns" class="underline decoration-line-strong underline-offset-4 transition-colors hover:text-ink-muted">{{ __('Turn off check-ins') }}</button>
                    </p>
                @endif

                @if ($feeling)
                    <form wire:submit="save" class="mt-3.5 space-y-2.5">
                        <label for="check-in-note" class="sr-only">{{ __('Anything you want to remember about today?') }}</label>
                        <textarea id="check-in-note" wire:model="note" rows="2" maxlength="1000"
                                  placeholder="{{ __('Anything you want to remember about today? Optional.') }}"
                                  class="block w-full resize-none rounded-xl border border-line bg-surface px-3 py-2 text-[0.95rem] leading-relaxed text-ink placeholder:text-ink-faint focus:border-calm focus:ring-2 focus:ring-calm/25 focus:outline-none"></textarea>
                        @error('note') <p role="alert" class="text-sm text-warm-text">{{ $message }}</p> @enderror
                        <div class="flex items-center justify-between gap-2">
                            @if ($changing)
                                <button type="button" wire:click="$set('changing', false)" class="rounded-full px-3 py-1.5 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">{{ __('Cancel') }}</button>
                            @else
                                <span></span>
                            @endif
                            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                                    class="inline-flex items-center gap-2 rounded-full bg-action px-5 py-1.5 text-sm font-medium text-on-ink transition-colors duration-200 hover:bg-action-hover disabled:opacity-60">
                                <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="save" />
                                {{ __('Save') }}
                            </button>
                        </div>
                    </form>
                @endif
            </section>
        @endif
    @endif
</div>

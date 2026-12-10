<div>
    @if (! $hidden)
        @if ($today && ! $changing)
            @php
                $heavy = $today->feeling === \bu\Social\Encouragement\Feeling::Heavy;
                $companyPost = __((string) config('bu.encouragement.company_post'));
                // Who sees the post, in plain words, for each level. Home reach is said honestly:
                // only people who follow you, or your Circle, get it on Home.
                $reach = [
                    'circle' => $circleCount > 0
                        ? trans_choice('Only the :count person in your Circle.|Only the :count people in your Circle.', $circleCount, ['count' => $circleCount])
                        : __('Your Circle is empty, so nobody would see it.'),
                    'friends' => __('Your friends and your Circle.'),
                    'friends_friends' => __('Your friends, their friends, and your Circle.'),
                    'public' => __('Anyone with an account here, on your profile. People who follow you see it on Home.'),
                ];
            @endphp
            {{-- Answered: the word and a kind line, then an offer of company on a harder day. --}}
            <section aria-label="{{ __('Your check-in today') }}"
                     class="animate-settle rounded-card border border-line/80 bg-surface px-4 pt-3.5 pb-4 sm:px-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $today->feeling->tint() }}">{{ $today->feeling->label() }}</span>
                        <span class="inline-flex items-center gap-1 truncate text-xs text-ink-faint"><x-bu::icon name="lock" class="size-3 shrink-0" /> {{ __('Only you see this') }}</span>
                    </div>
                    <button type="button" wire:click="change" class="-mr-1.5 shrink-0 rounded-full px-3 py-1.5 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">{{ __('Change') }}</button>
                </div>
                <p class="mt-2.5 text-[1rem] leading-relaxed text-ink">{{ $today->feeling->response() }}</p>

                @if ($today->feeling->mightWantCompany())
                    @if ($today->shared_publication_id)
                        <div class="mt-4 flex items-start gap-3 rounded-2xl bg-calm-soft/50 px-3.5 py-3">
                            <span class="mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-calm-text text-on-ink"><x-bu::icon name="check" class="size-4" /></span>
                            <p class="min-w-0 text-sm leading-relaxed text-ink">
                                {{ __('You asked for company.') }}
                                @if ($sharedLevel)
                                    <span class="text-ink-muted">{{ __('Shared with :level. People who reply are asked to listen, not fix.', ['level' => $sharedLevel->label()]) }}</span>
                                @endif
                                <a href="{{ route('bu.post', ['post' => $today->shared_publication_id]) }}" wire:navigate class="mt-1 block font-medium text-calm-text underline decoration-calm/40 underline-offset-4 hover:decoration-calm">{{ __('See your post') }}</a>
                            </p>
                        </div>
                    @elseif (! $today->company_declined)
                        <div x-data class="mt-4 rounded-2xl border border-line/70 bg-surface-sunken/40 p-3.5 sm:p-4">
                            <h3 class="flex items-center gap-2 text-[0.95rem] font-medium text-ink">
                                <x-bu::icon name="ear" class="size-4 text-calm-text" /> {{ __('Want some company?') }}
                            </h3>
                            <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ __('Let people know, without saying why.') }}</p>

                            <div class="mt-3" x-data="{ open: false }" x-on:keydown.escape="if (open) { open = false; $refs.audienceButton.focus() }" x-on:click.outside="open = false"
                                 x-on:focusout="if (! $el.contains($event.relatedTarget)) open = false">
                                <span id="company-audience-label" class="mb-2 block text-xs font-medium tracking-[0.06em] text-ink-muted uppercase">{{ __('Who to ask') }}</span>
                                <div class="relative">
                                    <button type="button" x-ref="audienceButton" x-on:click="open = ! open" x-bind:aria-expanded="open"
                                            aria-controls="company-audience-options" aria-labelledby="company-audience-label company-audience-selection"
                                            class="inline-flex min-h-11 items-center gap-2 rounded-full border border-line bg-surface px-4 py-2 text-sm font-medium text-ink-muted transition-colors hover:border-line-strong hover:text-ink focus-visible:ring-2 focus-visible:ring-calm/40 focus-visible:outline-none">
                                        <span id="company-audience-selection">
                                            @foreach ($companyLevels as $level)
                                                <span class="inline-flex items-center gap-1.5" x-show="$wire.companyAudience === '{{ $level->value }}'" @if ($level->value !== $companyAudience) x-cloak @endif>
                                                    <x-bu::icon :name="$level->icon()" class="size-4 shrink-0" /> {{ $level->label() }}
                                                </span>
                                            @endforeach
                                        </span>
                                        <x-bu::icon name="chevron-down" class="size-4 opacity-70" />
                                    </button>
                                    <div id="company-audience-options" x-cloak x-show="open" role="group" aria-labelledby="company-audience-label"
                                         class="absolute top-full left-0 z-40 mt-2 w-[min(18rem,calc(100vw-3rem))] rounded-2xl border border-line bg-surface p-1.5 shadow-lift">
                                        @foreach ($companyLevels as $level)
                                            <button type="button" x-bind:aria-pressed="$wire.companyAudience === '{{ $level->value }}'"
                                                    x-on:click="$wire.companyAudience = '{{ $level->value }}'; open = false; $refs.audienceButton.focus()"
                                                    x-bind:class="$wire.companyAudience === '{{ $level->value }}' && 'bg-calm-soft/60'"
                                                    class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm font-medium text-ink transition-colors hover:bg-surface-sunken/70 focus-visible:ring-2 focus-visible:ring-calm/40 focus-visible:outline-none">
                                                <x-bu::icon :name="$level->icon()" class="size-4 shrink-0 text-calm-text" />
                                                <span class="flex-1">{{ $level->label() }}</span>
                                                <x-bu::icon name="check" class="size-4 text-calm-text" x-show="$wire.companyAudience === '{{ $level->value }}'" x-cloak />
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <p class="mt-2.5 min-h-[2.5rem] text-sm leading-snug" role="status" aria-live="polite">
                                @foreach ($reach as $value => $line)
                                    <span x-show="$wire.companyAudience === '{{ $value }}'" @if ($value !== $companyAudience) x-cloak @endif
                                          @class(['inline-flex items-start gap-1.5', 'text-warm-text' => $value === 'public' || ($value === 'circle' && $circleCount === 0), 'text-ink-muted' => ! ($value === 'public' || ($value === 'circle' && $circleCount === 0))])>
                                        @if ($value === 'public')<x-bu::icon name="globe" class="mt-0.5 size-3.5 shrink-0" />@endif
                                        <span>{{ $line }}
                                            @if ($value === 'circle' && $circleCount === 0 && $privacyUrl)
                                                <a href="{{ $privacyUrl }}" wire:navigate class="font-medium underline underline-offset-4">{{ __('Choose your people') }}</a>
                                            @endif
                                        </span>
                                    </span>
                                @endforeach
                            </p>

                            <div class="mt-3 rounded-xl border border-dashed border-line-strong/70 bg-surface/70 px-3 py-2.5">
                                <p class="text-[0.95rem] text-ink">“{{ $companyPost }}”</p>
                                <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-muted">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-calm-soft/70 px-2 py-0.5 font-medium text-calm-text"><x-bu::icon name="ear" class="size-3" /> {{ __('Just listening') }}</span>
                                    <span>{{ __('This is all that is posted. Your check-in stays private.') }}</span>
                                </p>
                            </div>

                            @error('companyAudience') <p role="alert" class="mt-2 text-sm text-warm-text">{{ $message }}</p> @enderror

                            <div class="mt-3.5 flex flex-wrap items-center gap-2">
                                <button type="button" wire:click="askForCompany" wire:loading.attr="disabled" wire:target="askForCompany,declineCompany"
                                        x-bind:disabled="$wire.companyAudience === 'circle' && {{ $circleCount }} === 0"
                                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-action px-5 py-2.5 text-sm font-medium text-on-ink transition duration-200 hover:bg-action-hover active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-40 disabled:active:scale-100">
                                    <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="askForCompany" />
                                    {{ __('Ask for company') }}
                                </button>
                                <button type="button" wire:click="declineCompany" wire:loading.attr="disabled" wire:target="askForCompany,declineCompany"
                                        class="min-h-11 rounded-full px-4 py-2.5 text-sm font-medium text-ink-muted transition-colors hover:bg-surface hover:text-ink disabled:opacity-40">
                                    {{ __('No, thanks') }}
                                </button>
                            </div>
                        </div>
                    @endif

                    @if ($supportUrl && $heavy)
                        <p class="mt-3.5 flex items-start gap-2 px-0.5 text-sm leading-relaxed text-ink-muted">
                            <x-bu::icon name="life-buoy" class="mt-0.5 size-4 shrink-0 text-warm-text" />
                            <span>{{ __('If it feels like too much,') }}
                            <a href="{{ $supportUrl }}" wire:navigate class="font-medium text-calm-text underline decoration-calm/40 underline-offset-4 hover:decoration-calm">{{ __('support is here') }}</a>.</span>
                        </p>
                    @endif
                @endif
            </section>
        @else
            {{-- Asking. Every word is a fine answer, and skipping is too. --}}
            <section aria-labelledby="check-in-title"
                     class="animate-settle rounded-card border border-line/80 bg-gradient-to-br from-surface via-surface to-calm-soft/40 px-4 py-4 sm:px-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="check-in-title" class="font-display text-lg font-medium text-ink">{{ __('Checking In With Yourself.') }}</h2>
                        <p class="mt-0.5 flex items-center gap-1.5 text-xs text-ink-muted">{{ __('How are you feeling today?') }}</p>
                        <p class="mt-0.5 flex items-center gap-1.5 text-xs text-ink-muted"><x-bu::icon name="lock" class="size-3" /> {{ __('Just for you. Nobody else sees this.') }}</p>
                    </div>
                    @if (! $changing)
                        <button type="button" wire:click="notToday" class="-mt-1 -mr-1.5 shrink-0 rounded-full px-2.5 py-1 text-xs font-medium text-ink-faint transition-colors hover:bg-surface-sunken/70 hover:text-ink-muted">{{ __('Not today') }}</button>
                    @endif
                </div>

                <div role="radiogroup" aria-labelledby="check-in-title" class="mt-3.5 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                    @foreach ($feelings as $option)
                        <button type="button" role="radio" wire:click="choose('{{ $option->value }}')"
                                aria-checked="{{ $feeling === $option->value ? 'true' : 'false' }}"
                                @class([
                                    'cursor-pointer rounded-full border-2 px-4 py-2.5 text-sm font-medium transition-[border-color,box-shadow,transform] duration-200 hover:shadow-soft active:scale-[0.95]',
                                    $option->tint(),
                                    'border-current' => $feeling === $option->value,
                                    'border-transparent' => $feeling !== $option->value,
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
                                <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="save" />
                                {{ __('Save') }}
                            </button>
                        </div>
                    </form>
                @endif
            </section>
        @endif
    @endif
</div>

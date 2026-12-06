<div>
    <div class="px-4 pt-5 sm:px-0 lg:pt-8">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('coven.people') }}"
           class="-ml-2 inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
            <x-coven::icon name="chevron-down" class="size-4 rotate-90" /> {{ __('Back') }}
        </a>
    </div>

    <div class="space-y-3 px-3 pt-3 sm:px-0">
        <article class="animate-settle overflow-hidden rounded-card border border-line/80 bg-surface" aria-labelledby="profile-name">
            {{-- A soft band of the palette in place of a cover photo. --}}
            <div class="h-24 bg-gradient-to-br from-calm-soft via-shell to-warm-soft sm:h-28" aria-hidden="true"></div>

            <div class="px-5 pb-6 sm:px-7">
                <div class="-mt-10 flex items-end justify-between gap-3">
                    <x-coven::avatar :name="$name" :url="$avatar" size="lg"
                        class="!size-20 !text-2xl ring-4 ring-surface" />

                    <div class="flex items-center gap-2 pb-1">
                        @if ($messageUrl)
                            <a href="{{ $messageUrl }}" wire:navigate
                               class="inline-flex size-10 items-center justify-center rounded-full border border-line-strong text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60 sm:size-auto sm:gap-2 sm:px-4 sm:py-2 sm:text-sm sm:font-medium">
                                <x-coven::icon name="message" class="size-4" />
                                <span class="sr-only sm:not-sr-only">{{ __('Message') }}</span>
                            </a>
                        @endif
                        @if ($isOwn)
                            @if ($editUrl)
                                <a href="{{ $editUrl }}" class="inline-flex items-center gap-2 rounded-full border border-line-strong px-4 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60">
                                    <x-coven::icon name="pen" class="size-4" /> {{ __('Edit profile') }}
                                </a>
                            @endif
                        @elseif ($isFollowing)
                            <button type="button" wire:click="unfollow" wire:loading.attr="disabled"
                                    x-data="{ hover: false }" x-on:mouseenter="hover = true" x-on:mouseleave="hover = false"
                                    class="inline-flex min-w-28 items-center justify-center gap-2 rounded-full border border-line-strong px-4 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-warm hover:bg-warm-soft/60 hover:text-warm-text disabled:opacity-60">
                                <span x-show="! hover">{{ __('Following') }}</span>
                                <span x-show="hover" x-cloak>{{ __('Unfollow') }}</span>
                            </button>
                        @elseif ($canFollow)
                            <button type="button" wire:click="follow" wire:loading.attr="disabled"
                                    class="inline-flex min-w-28 items-center justify-center gap-2 rounded-full bg-action px-4 py-2 text-sm font-medium text-on-ink transition-colors duration-200 hover:bg-action/90 disabled:opacity-60">
                                <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="follow" />
                                {{ __('Follow') }}
                            </button>
                        @endif
                    </div>
                </div>

                <h1 id="profile-name" class="mt-4 font-display text-[1.6rem] leading-tight font-medium tracking-[-0.01em] text-ink">{{ $name }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-muted">
                    <span>{{ '@'.$handle }}</span>
                    @if ($isOwn)
                        <span class="rounded-full bg-calm-soft px-2 py-0.5 text-[0.65rem] font-medium tracking-wide text-calm-text uppercase">{{ __('You') }}</span>
                    @elseif ($followsYou)
                        <span class="rounded-full bg-surface-sunken px-2 py-0.5 text-xs text-ink-muted">{{ __('Follows you') }}</span>
                    @endif
                </p>

                @if ($bio)
                    <p class="mt-4 text-[1.0625rem] leading-relaxed break-words whitespace-pre-line text-ink">{{ $bio }}</p>
                @elseif ($isOwn)
                    <p class="mt-4 text-[0.95rem] leading-relaxed text-ink-muted">{{ __('Add a few words about yourself so people know who they are talking with.') }}</p>
                @endif

                @if ($canEncourage)
                    {{-- Encouragement: a warm thought, or a short thank-you note they can keep. --}}
                    <div x-data="{ writing: false, sent: false }"
                         x-on:coven-kind-word-sent.window="writing = false; sent = true; setTimeout(() => sent = false, 4000)"
                         class="mt-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-coven::warm-button :sent="$warmSentToday" :name="$name" action="$wire.thinkingOfYou()"
                                                  class="border border-line px-3.5 py-2 hover:border-calm" />
                            <button type="button" x-show="! writing" x-on:click="writing = true; $nextTick(() => $refs.kindWord.focus())"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-line px-3.5 py-2 text-sm text-ink-muted transition-colors duration-200 hover:border-warm hover:bg-warm-soft/50 hover:text-warm-text">
                                <x-coven::icon name="feather" class="size-[1.1rem]" /> {{ __('Send a kind word') }}
                            </button>
                            <p x-cloak x-show="sent" x-transition.opacity role="status" class="inline-flex items-center gap-1.5 text-sm text-calm-text">
                                <x-coven::icon name="check" class="size-4" /> {{ __(':name will find it in their Kind words.', ['name' => $name]) }}
                            </p>
                        </div>

                        <form x-cloak x-show="writing" wire:submit="sendKindWord"
                              x-transition:enter="transition ease-[var(--ease-calm)] duration-300" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                              x-data="{ length: 0 }"
                              class="mt-3 rounded-2xl border border-line bg-canvas/40 p-3.5 focus-within:border-warm/60 focus-within:shadow-soft">
                            <label for="kind-word" class="text-sm font-medium text-ink">{{ __('A kind word for :name', ['name' => $name]) }}</label>
                            <p class="mt-0.5 text-xs text-ink-muted">{{ __('A thank-you, or something you appreciate about them. They keep it; there is no reply thread.') }}</p>
                            <textarea id="kind-word" x-ref="kindWord" wire:model="kindWord" rows="3" maxlength="{{ $kindWordMax }}"
                                      x-on:input="length = $el.value.length"
                                      placeholder="{{ __('Thank you for…') }}"
                                      @error('kindWord') aria-invalid="true" aria-describedby="kind-word-error" @enderror
                                      class="mt-2 block w-full resize-none rounded-xl border border-line bg-surface px-3 py-2 text-[0.98rem] leading-relaxed text-ink placeholder:text-ink-faint focus:border-warm focus:ring-2 focus:ring-warm/20 focus:outline-none"></textarea>
                            @error('kindWord') <p id="kind-word-error" role="alert" class="mt-1 text-sm text-warm-text">{{ $message }}</p> @enderror
                            <div class="mt-2.5 flex items-center justify-end gap-2">
                                <span x-show="length > {{ (int) ($kindWordMax * 0.8) }}" x-cloak x-text="{{ $kindWordMax }} - length" class="mr-auto text-xs text-ink-faint tabular-nums"></span>
                                <button type="button" x-on:click="writing = false" class="rounded-full px-4 py-1.5 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">{{ __('Not now') }}</button>
                                <button type="submit" wire:loading.attr="disabled" wire:target="sendKindWord" x-bind:disabled="length === 0"
                                        class="inline-flex items-center gap-2 rounded-full bg-action px-4 py-1.5 text-sm font-medium text-on-ink transition-[background-color,opacity] duration-200 hover:bg-action-hover disabled:cursor-not-allowed disabled:opacity-40">
                                    <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="sendKindWord" />
                                    {{ __('Send') }}
                                </button>
                            </div>
                        </form>
                    </div>
                @elseif ($isOwn && Route::has('coven.kind-words'))
                    <a href="{{ route('coven.kind-words') }}" wire:navigate
                       class="mt-5 inline-flex items-center gap-1.5 rounded-full border border-line px-3.5 py-2 text-sm text-ink-muted transition-colors duration-200 hover:border-warm hover:bg-warm-soft/50 hover:text-warm-text">
                        <x-coven::icon name="feather" class="size-[1.1rem]" /> {{ __('Your kind words') }}
                    </a>
                @endif

                <dl class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-ink-muted">
                    @if ($joined)
                        <div class="flex items-center gap-1.5">
                            <x-coven::icon name="sprout" class="size-4 text-calm-text" />
                            <dt class="sr-only">{{ __('Joined') }}</dt>
                            <dd>{{ __('Here since :date', ['date' => $joined->translatedFormat('F Y')]) }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center gap-1.5">
                        <x-coven::icon :name="$visibility === 'public' ? 'globe' : ($visibility === 'followers' ? 'users' : 'lock')" class="size-4" />
                        <dt class="sr-only">{{ __('Profile visibility') }}</dt>
                        <dd>{{ match ($visibility) { 'public' => __('Open profile'), 'followers' => __('Followers only'), default => __('Private') } }}</dd>
                    </div>
                </dl>
            </div>
        </article>
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Following, gently') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
            {{ __('Following someone brings their posts into your Home feed. There are no follower counts here, and nobody is told when you stop following.') }}
        </p>
    </section>
</x-slot:aside>

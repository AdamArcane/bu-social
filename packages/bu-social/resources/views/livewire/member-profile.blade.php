<div>
    <div class="px-4 pt-5 sm:px-0 lg:pt-8">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('bu.people') }}"
           class="-ml-2 inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
            <x-bu::icon name="chevron-down" class="size-4 rotate-90" /> {{ __('Back') }}
        </a>
    </div>

    <div class="space-y-3 px-3 pt-3 sm:px-0">
        <article class="animate-settle overflow-hidden rounded-card border border-line/80 bg-surface" aria-labelledby="profile-name">
            {{-- A soft band of the palette in place of a cover photo. --}}
            <div class="h-24 bg-gradient-to-br from-calm-soft via-canvas to-warm-soft sm:h-28" aria-hidden="true"></div>

            <div class="px-5 pb-6 sm:px-7">
                <div class="-mt-10 flex flex-wrap items-end justify-between gap-3">
                    <x-bu::avatar :name="$name" :url="$avatar" size="lg"
                        class="!size-20 !text-2xl ring-4 ring-surface" />

                    <div class="flex flex-wrap items-center justify-end gap-2 pb-1">
                        @unless ($isOwn)
                            <x-bu::safety-menu type="profile" :id="$profileId" :handle="$handle" :name="$name" :restrict="$canRestrict" />
                        @endunless
                        @if ($messageUrl)
                            <a href="{{ $messageUrl }}" wire:navigate
                               class="inline-flex size-10 items-center justify-center rounded-full border border-line-strong text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60 sm:size-auto sm:gap-2 sm:px-4 sm:py-2 sm:text-sm sm:font-medium">
                                <x-bu::icon name="message" class="size-4" />
                                <span class="sr-only sm:not-sr-only">{{ __('Message') }}</span>
                            </a>
                        @endif
                        @if ($isOwn)
                            @if ($editUrl)
                                <a href="{{ $editUrl }}" class="inline-flex items-center gap-2 rounded-full border border-line-strong px-4 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60">
                                    <x-bu::icon name="pen" class="size-4" /> {{ __('Edit profile') }}
                                </a>
                            @endif
                        @else
                            @switch($friendship)
                                @case('incoming')
                                    <button type="button" wire:click="acceptFriend" wire:loading.attr="disabled"
                                            class="inline-flex items-center justify-center gap-2 rounded-full bg-action px-4 py-2 text-sm font-medium text-on-ink transition-colors duration-200 hover:bg-action/90 disabled:opacity-60">
                                        <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="acceptFriend" />
                                        <x-bu::icon name="user-check" class="size-4" wire:loading.remove wire:target="acceptFriend" />
                                        {{ __('Accept friend') }}
                                    </button>
                                    <button type="button" wire:click="declineFriend" wire:loading.attr="disabled"
                                            class="rounded-full px-3 py-2 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                                        {{ __('Not now') }}
                                    </button>
                                    @break
                                @case('requested')
                                    <button type="button" wire:click="cancelRequest" wire:loading.attr="disabled"
                                            x-data="{ hover: false }" x-on:mouseenter="hover = true" x-on:mouseleave="hover = false" x-on:focus="hover = true" x-on:blur="hover = false"
                                            class="inline-flex min-w-36 items-center justify-center gap-2 rounded-full border border-line-strong px-4 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-warm hover:bg-warm-soft/60 hover:text-warm-text disabled:opacity-60">
                                        <span x-show="! hover" class="inline-flex items-center gap-2"><x-bu::icon name="check" class="size-4" /> {{ __('Requested') }}</span>
                                        <span x-show="hover" x-cloak>{{ __('Cancel request') }}</span>
                                    </button>
                                    @break
                                @case('friends')
                                    <span class="inline-flex items-center gap-2 rounded-full bg-calm-soft px-4 py-2 text-sm font-medium text-calm-text">
                                        <x-bu::icon name="user-check" class="size-4" /> {{ __('Friends') }}
                                    </span>
                                    @break
                                @default
                                    <button type="button" wire:click="addFriend" wire:loading.attr="disabled"
                                            class="inline-flex items-center justify-center gap-2 rounded-full bg-action px-4 py-2 text-sm font-medium text-on-ink transition-colors duration-200 hover:bg-action/90 disabled:opacity-60">
                                        <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="addFriend" />
                                        <x-bu::icon name="user-plus" class="size-4" wire:loading.remove wire:target="addFriend" />
                                        {{ __('Add friend') }}
                                    </button>
                            @endswitch

                            @if ($isFollowing)
                                <button type="button" wire:click="unfollow" wire:loading.attr="disabled"
                                        x-data="{ hover: false }" x-on:mouseenter="hover = true" x-on:mouseleave="hover = false"
                                        class="inline-flex min-w-28 items-center justify-center gap-2 rounded-full border border-line-strong px-4 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-warm hover:bg-warm-soft/60 hover:text-warm-text disabled:opacity-60">
                                    <span x-show="! hover">{{ __('Following') }}</span>
                                    <span x-show="hover" x-cloak>{{ __('Unfollow') }}</span>
                                </button>
                            @elseif ($canFollow)
                                <button type="button" wire:click="follow" wire:loading.attr="disabled"
                                        class="inline-flex min-w-28 items-center justify-center gap-2 rounded-full border border-line-strong px-4 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60 disabled:opacity-60">
                                    <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="follow" />
                                    {{ __('Follow') }}
                                </button>
                            @endif

                            {{-- Quieter choices: the Circle, and ending a friendship. --}}
                            <div x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false" class="relative">
                                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-haspopup="menu"
                                        class="inline-flex size-9 items-center justify-center rounded-full border border-line text-ink-muted transition-colors hover:border-calm hover:text-ink">
                                    <x-bu::icon name="chevron-down" class="size-4" />
                                    <span class="sr-only">{{ __('More choices for :name', ['name' => $name]) }}</span>
                                </button>
                                <div x-cloak x-show="open" role="menu"
                                     x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                                     class="absolute top-full right-0 z-40 mt-2 w-72 rounded-2xl border border-line bg-surface p-1.5 text-left shadow-lift">
                                    @if ($inCircle)
                                        <button type="button" role="menuitem" wire:click="removeFromCircle" x-on:click="open = false"
                                                class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-surface-sunken/70">
                                            <x-bu::icon name="circle-dot" class="mt-0.5 size-4 text-calm-text" />
                                            <span>
                                                <span class="block text-sm font-medium text-ink">{{ __('Take out of your Circle') }}</span>
                                                <span class="block text-xs text-ink-muted">{{ __('They are not told.') }}</span>
                                            </span>
                                        </button>
                                    @else
                                        <button type="button" role="menuitem" wire:click="addToCircle" x-on:click="open = false" @disabled($circleFull)
                                                class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-surface-sunken/70 disabled:opacity-60">
                                            <x-bu::icon name="circle-dot" class="mt-0.5 size-4 text-calm-text" />
                                            <span>
                                                <span class="block text-sm font-medium text-ink">{{ __('Add to your Circle') }}</span>
                                                <span class="block text-xs text-ink-muted">{{ $circleFull ? __('Your Circle is full.') : __('Only you can see who is in it. They are not told.') }}</span>
                                            </span>
                                        </button>
                                    @endif
                                    @if ($friendship === 'friends')
                                        <button type="button" role="menuitem" wire:click="unfriend" wire:confirm="{{ __('End your friendship with :name? They are not told, and you both keep following each other.', ['name' => $firstName]) }}" x-on:click="open = false"
                                                class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-surface-sunken/70">
                                            <x-bu::icon name="x" class="mt-0.5 size-4 text-warm-text" />
                                            <span class="block text-sm font-medium text-ink">{{ __('Unfriend') }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                @if ($notice)
                    <p role="status" class="mt-4 rounded-xl bg-warm-soft/70 px-3 py-2 text-sm text-warm-text">{{ $notice }}</p>
                @endif

                <h1 id="profile-name" class="mt-4 font-display text-[1.6rem] leading-tight font-medium tracking-[-0.01em] text-ink">{{ $name }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-muted">
                    <span>{{ '@'.$handle }}</span>
                    @if ($isNew)
                        <x-bu::new-chip />
                    @endif
                    @if ($isOwn)
                        <span class="rounded-full bg-calm-soft px-2 py-0.5 text-[0.65rem] font-medium tracking-wide text-calm-text uppercase">{{ __('You') }}</span>
                    @else
                        @if ($inCircle)
                            <span class="inline-flex items-center gap-1 rounded-full bg-calm-soft px-2 py-0.5 text-xs text-calm-text" title="{{ __('Only you can see this') }}">
                                <x-bu::icon name="circle-dot" class="size-3" /> {{ __('In your Circle') }}
                            </span>
                        @endif
                        @if ($followsYou)
                            <span class="rounded-full bg-surface-sunken px-2 py-0.5 text-xs text-ink-muted">{{ __('Follows you') }}</span>
                        @endif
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
                         x-on:bu-kind-word-sent.window="writing = false; sent = true; setTimeout(() => sent = false, 4000)"
                         class="mt-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-bu::warm-button :sent="$warmSentToday" :name="$name" action="$wire.warmThought()"
                                                  class="border border-line px-3.5 py-2 hover:border-calm" />
                            <button type="button" x-show="! writing" x-on:click="writing = true; $nextTick(() => $refs.kindWord.focus())"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-line px-3.5 py-2 text-sm text-ink-muted transition-colors duration-200 hover:border-warm hover:bg-warm-soft/50 hover:text-warm-text">
                                <x-bu::icon name="feather" class="size-[1.1rem]" /> {{ __('Send a kind word') }}
                            </button>
                            <p x-cloak x-show="sent" x-transition.opacity role="status" class="inline-flex items-center gap-1.5 text-sm text-calm-text">
                                <x-bu::icon name="check" class="size-4" /> {{ __(':name will find it in their Kind words.', ['name' => $name]) }}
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
                                    <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="sendKindWord" />
                                    {{ __('Send') }}
                                </button>
                            </div>
                        </form>
                    </div>
                @elseif ($isOwn && Route::has('bu.kind-words'))
                    <a href="{{ route('bu.kind-words') }}" wire:navigate
                       class="mt-5 inline-flex items-center gap-1.5 rounded-full border border-line px-3.5 py-2 text-sm text-ink-muted transition-colors duration-200 hover:border-warm hover:bg-warm-soft/50 hover:text-warm-text">
                        <x-bu::icon name="feather" class="size-[1.1rem]" /> {{ __('Your kind words') }}
                    </a>
                @endif

                <dl class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-ink-muted">
                    @if ($joined)
                        <div class="flex items-center gap-1.5">
                            <x-bu::icon name="sprout" class="size-4 text-calm-text" />
                            <dt class="sr-only">{{ __('Joined') }}</dt>
                            <dd>{{ __('Here since :date', ['date' => $joined->translatedFormat('F Y')]) }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center gap-1.5">
                        <x-bu::icon :name="$level->icon()" class="size-4" />
                        <dt class="sr-only">{{ __('Profile visible to') }}</dt>
                        <dd>
                            @if ($privacyUrl)
                                <a href="{{ $privacyUrl }}" wire:navigate class="underline decoration-line-strong underline-offset-4 transition-colors hover:text-calm-text">{{ __('Visible to :level', ['level' => $level->label()]) }}</a>
                            @else
                                {{ __('Visible to :level', ['level' => $level->label()]) }}
                            @endif
                        </dd>
                    </div>
                </dl>

                @unless ($canSeeDetails)
                    <div class="mt-5 flex items-start gap-3 rounded-2xl bg-surface-sunken/60 px-4 py-3.5">
                        <x-bu::icon name="lock" class="mt-0.5 size-4 text-ink-muted" />
                        <p class="text-sm leading-relaxed text-ink-muted">
                            @if ($level === \bu\Social\Privacy\Level::Circle)
                                {{ __(':name keeps their profile for the few people closest to them.', ['name' => $firstName]) }}
                            @elseif ($level === \bu\Social\Privacy\Level::Friends)
                                {{ __(':name shares their profile with friends. Once you are friends, their posts and story show here.', ['name' => $firstName]) }}
                            @else
                                {{ __(':name shares their profile with friends and their friends.', ['name' => $firstName]) }}
                            @endif
                        </p>
                    </div>
                @endunless
            </div>
        </article>

        @if ($canSeeDetails)
            <section aria-labelledby="profile-posts" class="space-y-3 pt-2">
                <h2 id="profile-posts" class="px-2 font-display text-lg font-medium text-ink sm:px-1">{{ $isOwn ? __('Your posts') : __('Posts') }}</h2>

                @forelse ($posts as $post)
                    <x-bu::post-card :post="$post" :can-react="$canReact" wire:key="profile-post-{{ $post->id }}" />
                @empty
                    <p class="rounded-card border border-dashed border-line px-5 py-8 text-center text-sm text-ink-muted">
                        {{ $isOwn ? __('What you share appears here, each post visible only to the people you chose.') : __('Nothing shared with you yet.') }}
                    </p>
                @endforelse

                @if ($hasMore)
                    <div x-data x-intersect.margin.400px="$wire.loadMore()" class="flex justify-center py-6">
                        <button type="button" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore"
                                class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                            <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="loadMore" />
                            {{ __('Show more') }}
                        </button>
                    </div>
                @endif
            </section>
        @endif
    </div>
    @if ($restricting)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="restrict-title"
             x-data x-on:keydown.escape.window="$wire.set('restricting', false)">
            <div wire:click="$set('restricting', false)" class="absolute inset-0 bg-ink/40 backdrop-blur-[3px]" aria-hidden="true"></div>
            <div x-trap.inert.noscroll class="pb-safe relative max-h-[92dvh] w-full overflow-y-auto overscroll-contain rounded-t-[1.75rem] border border-line bg-surface px-6 pt-6 pb-6 shadow-lift sm:max-w-lg sm:rounded-card sm:px-7">
                <h2 id="restrict-title" class="font-display text-xl font-medium text-ink">{{ __('Pause or close :name’s account', ['name' => $name]) }}</h2>
                <p class="mt-1 mb-4 text-sm text-ink-muted">{{ __('Only administrators can do this. Everything is recorded.') }}</p>
                @livewire('bu::restrict-member', ['profileId' => $profileId], key('restrict-profile'))
                <button type="button" wire:click="$set('restricting', false)" class="cs-btn mt-2 w-full text-ink-muted hover:text-ink">{{ __('Cancel') }}</button>
            </div>
        </div>
    @endif
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Friends and following') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
            {{ __('Following brings someone\'s posts into your Home. Friends is a two-way choice: it lets you see what they share with friends, and when you become friends you follow each other.') }}
        </p>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
            {{ __('Nobody is told when you unfollow, decline, or change your Circle.') }}
        </p>
    </section>
</x-slot:aside>

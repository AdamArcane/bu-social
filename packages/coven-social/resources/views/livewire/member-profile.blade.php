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
                        @unless ($isOwn)
                            <x-coven::safety-menu type="profile" :id="$profileId" :handle="$handle" :name="$name" />
                        @endunless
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

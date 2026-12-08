<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Privacy') }}</h1>
        <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">
            {{ __('Choose who sees what. Each choice includes everyone closer to you, so sharing with Friends also reaches your Circle.') }}
        </p>
    </div>

    <div class="space-y-4 px-3 pb-10 sm:px-0">
        {{-- Circle --}}
        <section aria-labelledby="circle-heading" class="rounded-card border border-line/80 bg-surface p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="circle-heading" class="flex items-center gap-2 font-display text-xl font-medium text-ink">
                        <x-bu::icon name="circle-dot" class="size-5 text-calm-text" /> {{ __('Your Circle') }}
                    </h2>
                    <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                        {{ __('The few people closest to you. Only you can see who is in it, and nobody is told when you add or remove them.') }}
                    </p>
                </div>
                <span class="shrink-0 rounded-full bg-surface-sunken px-2.5 py-1 text-xs text-ink-muted tabular-nums">{{ $circle->count() }} / {{ $limit }}</span>
            </div>

            @if ($circle->isNotEmpty())
                <ul class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('People in your Circle') }}">
                    @foreach ($circle as $person)
                        <li wire:key="circle-{{ $person['id'] }}" class="animate-settle inline-flex items-center gap-2 rounded-full border border-line bg-canvas/60 py-1 pr-1 pl-1">
                            <a href="{{ $person['url'] }}" wire:navigate class="inline-flex items-center gap-2 rounded-full pr-1">
                                <x-bu::avatar :name="$person['name']" :url="$person['avatar']" size="sm" />
                                <span class="max-w-36 truncate text-sm text-ink">{{ $person['name'] }}</span>
                            </a>
                            <button type="button" wire:click="removeFromCircle('{{ $person['id'] }}')"
                                    class="inline-flex size-7 items-center justify-center rounded-full text-ink-faint transition-colors hover:bg-warm-soft hover:text-warm-text">
                                <x-bu::icon name="x" class="size-3.5" />
                                <span class="sr-only">{{ __('Take :name out of your Circle', ['name' => $person['name']]) }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($notice)
                <p role="status" class="mt-4 rounded-xl bg-warm-soft/70 px-3 py-2 text-sm text-warm-text">{{ $notice }}</p>
            @endif

            @unless ($full)
                <div class="mt-5">
                    <label for="circle-find" class="text-sm font-medium text-ink">{{ __('Add someone') }}</label>
                    <div class="relative mt-2">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-faint">
                            <x-bu::icon name="search" class="size-4" />
                        </span>
                        <input id="circle-find" type="search" wire:model.live.debounce.300ms="find" maxlength="101" autocomplete="off" autocapitalize="none" spellcheck="false"
                               placeholder="{{ __('Name or @handle') }}"
                               class="w-full rounded-full border border-line bg-canvas/50 py-2.5 pr-4 pl-10 text-[0.95rem] text-ink placeholder:text-ink-faint focus:border-calm focus:ring-2 focus:ring-calm/25 focus:outline-none [&::-webkit-search-cancel-button]:hidden">
                    </div>

                    @php $options = $find !== '' ? $results : $suggestions; @endphp
                    @if ($options->isNotEmpty())
                        @if ($find === '')
                            <p class="mt-3 text-xs font-medium tracking-wide text-ink-faint uppercase">{{ __('Your friends') }}</p>
                        @endif
                        <ul class="mt-2 divide-y divide-line/70" aria-live="polite">
                            @foreach ($options as $person)
                                <li wire:key="option-{{ $person['id'] }}" class="flex items-center gap-3 py-2.5">
                                    <x-bu::avatar :name="$person['name']" :url="$person['avatar']" size="sm" />
                                    <span class="min-w-0 flex-1 leading-tight">
                                        <span class="block truncate text-sm font-medium text-ink">{{ $person['name'] }}</span>
                                        <span class="block truncate text-xs text-ink-muted">{{ '@'.$person['handle'] }}</span>
                                    </span>
                                    <button type="button" wire:click="addToCircle('{{ $person['id'] }}')" wire:loading.attr="disabled"
                                            class="inline-flex items-center gap-1.5 rounded-full border border-line-strong px-3 py-1.5 text-sm font-medium text-ink transition-colors hover:border-calm hover:bg-calm-soft/60 disabled:opacity-60">
                                        <x-bu::icon name="circle-dot" class="size-3.5 text-calm-text" /> {{ __('Add') }}
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @elseif ($find !== '')
                        <p class="mt-3 text-sm text-ink-muted" aria-live="polite">{{ __('No one by that name.') }}</p>
                    @endif
                </div>
            @else
                <p class="mt-4 text-sm text-ink-muted">{{ __('Your Circle is full. Take someone out to add someone new.') }}</p>
            @endunless
        </section>

        {{-- Profile --}}
        <section aria-labelledby="profile-level-heading" class="rounded-card border border-line/80 bg-surface p-5 sm:p-6">
            <h2 id="profile-level-heading" class="font-display text-xl font-medium text-ink">{{ __('Who can see your profile') }}</h2>
            <p class="mt-1 mb-4 text-sm leading-relaxed text-ink-muted">
                {{ __('Your bio and your posts list. Anyone can still find your name, so people you know can reach you.') }}
            </p>
            <x-bu::level-picker model="profileLevel" :levels="$profileLevels" :counts="$counts" :saved="$saved === 'profile'" :label="__('Who can see your profile')" />
        </section>

        {{-- Search --}}
        <section aria-labelledby="search-level-heading" class="rounded-card border border-line/80 bg-surface p-5 sm:p-6">
            <h2 id="search-level-heading" class="font-display text-xl font-medium text-ink">{{ __('Who can find you in search') }}</h2>
            <p class="mt-1 mb-4 text-sm leading-relaxed text-ink-muted">
                {{ __('People outside this level will not see your name or handle in search. They can still open your profile if they have your link, and what they see there follows your profile setting.') }}
            </p>
            <x-bu::level-picker model="searchLevel" :levels="$profileLevels" :counts="$counts" :saved="$saved === 'search'" :label="__('Who can find you in search')" />
        </section>

        {{-- Posts --}}
        <section aria-labelledby="post-default-heading" class="rounded-card border border-line/80 bg-surface p-5 sm:p-6">
            <h2 id="post-default-heading" class="font-display text-xl font-medium text-ink">{{ __('New posts start as') }}</h2>
            <p class="mt-1 mb-4 text-sm leading-relaxed text-ink-muted">
                {{ __('You can still choose for each post as you write it. Changing this does not touch what you have already shared.') }}
            </p>
            <x-bu::level-picker model="postDefault" :levels="$postLevels" :counts="$counts" :saved="$saved === 'posts'" :label="__('New posts start as')" />
        </section>
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('How the levels fit') }}</h2>
        <ol class="mt-3 space-y-2.5 text-sm leading-relaxed text-ink-muted">
            @foreach (\bu\Social\Privacy\Level::forSettings() as $level)
                <li class="flex items-start gap-2.5">
                    <x-bu::icon :name="$level->icon()" class="mt-0.5 size-4 text-calm-text" />
                    <span><span class="font-medium text-ink">{{ $level->label() }}</span> &middot; {{ $level->hint() }}</span>
                </li>
            @endforeach
        </ol>
        <p class="mt-4 text-sm leading-relaxed text-ink-muted">{{ __('Someone you block sees none of it, whatever you choose here.') }}</p>
    </section>
</x-slot:aside>

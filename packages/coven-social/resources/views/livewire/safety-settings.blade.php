<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Muted and blocked') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('Everyone and everything you have stepped back from. Nobody is told, and you can change your mind any time.') }}</p>
    </div>

    <div class="space-y-8 px-3 sm:px-0">
        @foreach ([
            ['key' => 'muted', 'title' => __('Muted people'), 'hint' => __('Their posts and discussions stay out of your Home feed. They can still see you.'), 'people' => $mutedPeople, 'action' => __('Unmute')],
            ['key' => 'blocked', 'title' => __('Blocked people'), 'hint' => __('You cannot see each other or message each other.'), 'people' => $blocked, 'action' => __('Unblock')],
        ] as $section)
            <section aria-labelledby="safety-{{ $section['key'] }}">
                <h2 id="safety-{{ $section['key'] }}" class="px-1 text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ $section['title'] }}</h2>
                <p class="mt-1 px-1 text-sm text-ink-muted">{{ $section['hint'] }}</p>
                @if ($section['people']->isEmpty())
                    <p class="mt-3 rounded-card border border-dashed border-line-strong/70 px-5 py-6 text-center text-sm text-ink-faint">{{ __('Nobody here.') }}</p>
                @else
                    <ul class="mt-3 divide-y divide-line/70 overflow-hidden rounded-card border border-line bg-surface">
                        @foreach ($section['people'] as $person)
                            <li wire:key="{{ $section['key'] }}-{{ $person['id'] }}" class="flex items-center gap-3.5 px-4 py-3 sm:px-5">
                                <x-coven::avatar :name="$person['name']" :url="$person['avatar']" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[0.95rem] font-medium text-ink">{{ $person['name'] }}</p>
                                    <p class="truncate text-sm text-ink-muted">{{ '@'.$person['handle'] }}</p>
                                </div>
                                <button type="button"
                                        @if ($section['key'] === 'muted')
                                            wire:click="unmute('profile', '{{ $person['id'] }}')"
                                        @else
                                            wire:click="unblock('{{ $person['id'] }}')"
                                            wire:confirm="{{ __('Unblock :name? You will be able to see each other again.', ['name' => $person['name']]) }}"
                                        @endif
                                        wire:loading.attr="disabled" class="cs-btn cs-btn--ghost shrink-0">
                                    {{ $section['action'] }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach

        <section aria-labelledby="safety-groups">
            <h2 id="safety-groups" class="px-1 text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('Muted groups') }}</h2>
            <p class="mt-1 px-1 text-sm text-ink-muted">{{ __('You are still a member. Their discussions just stay out of your Home feed.') }}</p>
            @if ($mutedGroups->isEmpty())
                <p class="mt-3 rounded-card border border-dashed border-line-strong/70 px-5 py-6 text-center text-sm text-ink-faint">{{ __('No muted groups.') }}</p>
            @else
                <ul class="mt-3 divide-y divide-line/70 overflow-hidden rounded-card border border-line bg-surface">
                    @foreach ($mutedGroups as $group)
                        <li wire:key="group-{{ $group['id'] }}" class="flex items-center gap-3.5 px-4 py-3 sm:px-5">
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl {{ $group['style']['tint'] }}">
                                <x-coven::icon :name="$group['style']['icon']" class="size-5" />
                            </span>
                            <p class="min-w-0 flex-1 truncate text-[0.95rem] font-medium text-ink">{{ $group['name'] }}</p>
                            <button type="button" wire:click="unmute('group', '{{ $group['id'] }}')" wire:loading.attr="disabled" class="cs-btn cs-btn--ghost shrink-0">{{ __('Unmute') }}</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Mute or block?') }}</h2>
        <ul class="mt-4 space-y-3 text-sm leading-relaxed text-ink">
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-calm"></span><span><strong class="font-medium">{{ __('Mute') }}</strong> {{ __('when you just need a break from someone.') }}</span></li>
            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-warm"></span><span><strong class="font-medium">{{ __('Block') }}</strong> {{ __('when you do not want any contact at all.') }}</span></li>
        </ul>
    </section>
    <x-coven::help-links />
</x-slot:aside>

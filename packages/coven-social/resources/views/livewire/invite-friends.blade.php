<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Invite friends') }}</h1>
        <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">{{ __('Know someone who would feel at home here? Send them your link. Anyone can join, so it is a warm hello, not a key.') }}</p>
    </div>

    <div class="space-y-4 px-3 sm:px-0">
        {{-- Your link. --}}
        <section aria-labelledby="invite-yours" class="relative overflow-hidden rounded-card border border-line/80 bg-surface shadow-soft">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-calm-soft/70 to-surface/0" aria-hidden="true"></div>

            <div class="relative px-5 pt-5 pb-5 sm:px-6 sm:pt-6">
                <h2 id="invite-yours" class="font-display text-xl font-medium text-ink">{{ __('Your invite link') }}</h2>

                {{-- What a friend sees first: your note, in your name. --}}
                <figure class="mt-4 flex items-start gap-3">
                    <x-coven::avatar :name="\Coven\Social\Encouragement\People::name($viewerProfile)" :url="$viewerAvatar" size="md" />
                    <div class="min-w-0">
                        <figcaption class="text-xs font-medium tracking-wide text-ink-faint">{{ __('What they will see') }}</figcaption>
                        <blockquote class="mt-1 rounded-2xl rounded-tl-md border border-line/70 bg-surface px-4 py-3 font-display text-[1.05rem] leading-snug text-ink italic shadow-soft">
                            {{ $personal['text'] }}
                        </blockquote>
                    </div>
                </figure>

                <x-coven::share-link class="mt-5" :url="$personal['url']" :text="$personal['text']" :title="$personal['title']" :label="__('your invite link')" />

                <p class="mt-4 flex items-start gap-2 text-[0.8rem] leading-relaxed text-ink-muted">
                    <x-coven::icon name="lock" class="mt-0.5 size-3.5 text-ink-faint" />
                    <span>{{ __('Anyone with this link sees your name and photo. If they join, you get one quiet note, and they choose whether to connect with you.') }}</span>
                </p>
            </div>
        </section>

        {{-- A link per group. --}}
        <section aria-labelledby="invite-groups" class="rounded-card border border-line/80 bg-surface">
            <div class="px-5 pt-5 sm:px-6">
                <h2 id="invite-groups" class="font-display text-xl font-medium text-ink">{{ __('Invite someone into a group') }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ __('They join the group as soon as they sign up, so they land somewhere with people already talking.') }}</p>
            </div>

            @if ($groups->isEmpty())
                <div class="mx-5 mt-4 mb-5 flex items-center gap-3 rounded-2xl border border-dashed border-line-strong/70 px-4 py-4 sm:mx-6">
                    <x-coven::icon name="compass" class="size-5 text-ink-faint" />
                    <p class="flex-1 text-sm text-ink-muted">{{ __('Join a group and you can invite people straight into it.') }}</p>
                    <a href="{{ route('coven.groups') }}" wire:navigate class="shrink-0 rounded-full px-3 py-1.5 text-sm font-medium text-calm-text transition-colors hover:bg-calm-soft/60">{{ __('Find groups') }}</a>
                </div>
            @else
                <ul class="mt-3 divide-y divide-line/60 pb-2">
                    @foreach ($groups as $group)
                        <li id="group-{{ $group['slug'] }}" wire:key="invite-group-{{ $group['slug'] }}"
                            class="flex scroll-mt-24 items-center gap-3.5 px-5 py-3 transition-colors duration-700 target:bg-calm-soft/50 sm:px-6">
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl {{ $group['style']['tint'] }}">
                                <x-coven::icon :name="$group['style']['icon']" class="size-[1.15rem]" />
                            </span>
                            <span class="min-w-0 flex-1 truncate font-medium text-ink">{{ $group['name'] }}</span>
                            <x-coven::share-link compact :url="$group['url']" :text="$group['text']" :title="$group['name']" :label="__('the invite link for :group', ['group' => $group['name']])" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Who came through. --}}
        <section aria-labelledby="invite-joined" class="rounded-card border border-line/80 bg-surface px-5 py-5 sm:px-6">
            <h2 id="invite-joined" class="font-display text-xl font-medium text-ink">{{ __('Joined through your links') }}</h2>

            @if ($joined->isEmpty())
                <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ __('When someone joins through one of your links, they will show up here.') }}</p>
            @else
                <ul class="mt-4 space-y-3.5">
                    @foreach ($joined as $person)
                        <li wire:key="invite-joined-{{ $person['profile']->getKey() }}" class="flex items-center justify-between gap-3">
                            <x-coven::author :profile="$person['profile']" :viewable="$person['viewable']" :time="$person['time']" />
                            @if ($person['group'])
                                <span class="shrink-0 truncate rounded-full bg-surface-sunken px-2.5 py-1 text-xs text-ink-muted">{{ $person['group'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Start over. --}}
        <section aria-labelledby="invite-renew" x-data="{ confirming: false }" class="rounded-card border border-line/80 bg-surface px-5 py-5 sm:px-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1 basis-60">
                    <h2 id="invite-renew" class="font-medium text-ink">{{ __('Make new links') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-ink-muted">{{ __('Shared a link somewhere you would rather not have? New links replace all of yours, group links too. The old ones stop working. Anyone who already joined is not affected.') }}</p>
                </div>
                <div class="flex shrink-0 items-center gap-1 text-sm">
                    <button type="button" x-show="! confirming" x-on:click="confirming = true"
                            class="rounded-full border border-line-strong px-4 py-2 font-medium text-ink transition-colors hover:border-warm hover:bg-warm-soft/50">
                        {{ __('Make new links') }}
                    </button>
                    <span x-cloak x-show="confirming" class="inline-flex items-center gap-1">
                        <button type="button" x-on:click="confirming = false" class="rounded-full px-3 py-2 text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">{{ __('Keep them') }}</button>
                        <button type="button" wire:click="renew" x-on:click="confirming = false" wire:loading.attr="disabled" wire:target="renew"
                                class="inline-flex items-center gap-2 rounded-full bg-action px-4 py-2 font-medium text-on-ink transition-colors hover:bg-action-hover disabled:opacity-60">
                            <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="renew" />
                            {{ __('Replace my links') }}
                        </button>
                    </span>
                </div>
            </div>

            @error('renew')
                <p class="mt-3 text-sm text-warm-text" role="alert">{{ $message }}</p>
            @enderror
            @if ($renewed)
                <p class="mt-3 inline-flex items-center gap-2 text-sm text-calm-text" role="status">
                    <x-coven::icon name="check" class="size-4" /> {{ __('Done. Your old links no longer work, and the ones above are new.') }}
                </p>
            @endif
        </section>
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Gentle by design') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
            {{ __('There are no rewards, totals or reminders here. We never ask for your contacts and never message anyone for you. A link from you is just that: you, saying come on in.') }}
        </p>
    </section>
</x-slot:aside>

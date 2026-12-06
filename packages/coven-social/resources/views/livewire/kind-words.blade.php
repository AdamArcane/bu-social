<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Kind words') }}</h1>
        <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">{{ __('Notes people have sent you. Only you can see them, so come back whenever you need to.') }}</p>
    </div>

    <div class="space-y-3 px-3 sm:px-0">
        @forelse ($notes as $note)
            <article wire:key="kind-word-{{ $note->getKey() }}" x-data="{ confirming: false }"
                     class="animate-settle relative overflow-hidden rounded-card border border-line/80 bg-surface px-5 py-5 sm:px-6"
                     aria-label="{{ __('A kind word from :name', ['name' => \Coven\Social\Encouragement\People::name($note->sender)]) }}">
                <span class="absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-warm/70 to-warm/20" aria-hidden="true"></span>

                <div class="flex items-start justify-between gap-3">
                    <x-coven::icon name="feather" class="mt-1 size-5 text-warm-text/80" />
                    @if (isset($new[$note->getKey()]))
                        <span class="rounded-full bg-warm-soft px-2 py-0.5 text-[0.65rem] font-medium tracking-wide text-warm-text uppercase">{{ __('New') }}</span>
                    @endif
                </div>

                <blockquote class="mt-3 font-display text-[1.2rem] leading-relaxed break-words whitespace-pre-line text-ink">{{ $note->body }}</blockquote>

                <footer class="mt-4 flex flex-wrap items-center justify-between gap-2">
                    <x-coven::author :profile="$note->sender" :viewable="isset($viewableSenders[$note->sender_profile_id])" :time="$note->created_at" />

                    <div class="flex items-center gap-1 text-sm">
                        <button type="button" x-show="! confirming" x-on:click="confirming = true"
                                class="rounded-full px-3 py-1.5 text-ink-faint transition-colors hover:bg-surface-sunken/70 hover:text-ink-muted">
                            {{ __('Let go') }}
                        </button>
                        <span x-cloak x-show="confirming" class="inline-flex items-center gap-1">
                            <span class="px-1 text-ink-muted">{{ __('Remove this note for good?') }}</span>
                            <button type="button" x-on:click="confirming = false" class="rounded-full px-3 py-1.5 font-medium text-ink transition-colors hover:bg-surface-sunken/70">{{ __('Keep it') }}</button>
                            <button type="button" wire:click="letGo({{ $note->getKey() }})" class="rounded-full px-3 py-1.5 text-warm-text transition-colors hover:bg-warm-soft/60">{{ __('Remove') }}</button>
                        </span>
                    </div>
                </footer>
            </article>
        @empty
            <div class="flex flex-col items-center rounded-card border border-dashed border-line-strong/70 px-6 py-14 text-center">
                <span class="inline-flex size-14 items-center justify-center rounded-full bg-warm-soft text-warm-text">
                    <x-coven::icon name="feather" class="size-7" />
                </span>
                <h2 class="mt-5 font-display text-xl font-medium text-ink">{{ __('Nothing here yet') }}</h2>
                <p class="mt-2 max-w-sm text-[0.95rem] leading-relaxed text-ink-muted">
                    {{ __('When someone sends you a thank-you or a few words of appreciation, it is kept here for you. You can send one too, from anyone’s profile.') }}
                </p>
                <a href="{{ route('coven.people') }}" wire:navigate
                   class="mt-6 inline-flex items-center gap-2 rounded-full border border-line-strong px-5 py-2 text-sm font-medium text-ink transition-colors duration-200 hover:border-warm hover:bg-warm-soft/50">
                    <x-coven::icon name="users" class="size-4" /> {{ __('Find someone to thank') }}
                </a>
            </div>
        @endforelse
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('Yours to keep') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
            {{ __('Kind words are one-way notes. Nobody else sees them, the sender is never told whether you read them, and you never owe a reply.') }}
        </p>
    </section>
</x-slot:aside>

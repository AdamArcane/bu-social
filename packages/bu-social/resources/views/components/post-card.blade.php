@props(['post', 'canReact' => false, 'linked' => true, 'eager' => false])
@php
    /** @var \bu\Social\Feed\PostView $post */
    $level = \bu\Social\Privacy\Level::tryFrom($post->audience);
    $audience = $level ? ['icon' => $level->icon(), 'label' => $level->label()] : null;
    $published = $post->publishedAt;
    $relative = $published->diffInHours(now()) < 24
        ? $published->diffForHumans(short: true)
        : ($published->isCurrentYear() ? $published->translatedFormat('j M') : $published->translatedFormat('j M Y'));
    $postUrl = route('bu.post', ['post' => $post->id]);
    $profileUrl = $post->authorViewable ? route('bu.profile', ['handle' => $post->authorHandle]) : null;
@endphp
<article {{ $attributes->class('animate-settle rounded-card border border-line/80 bg-surface px-4 py-4 transition-shadow duration-300 hover:shadow-soft sm:px-5') }}
         aria-labelledby="post-{{ $post->id }}-author">
    <header class="flex items-center gap-3">
        @if ($profileUrl)
            <a href="{{ $profileUrl }}" wire:navigate tabindex="-1" aria-hidden="true" class="shrink-0">
                <x-bu::avatar :name="$post->authorName" :url="$post->authorAvatarUrl" :initials="$post->initials()" />
            </a>
        @else
            <x-bu::avatar :name="$post->authorName" :url="$post->authorAvatarUrl" :initials="$post->initials()" class="shrink-0" />
        @endif
        <div class="min-w-0 flex-1 leading-tight">
            <p id="post-{{ $post->id }}-author" class="truncate text-[0.95rem] font-medium text-ink">
                @if ($profileUrl)
                    <a href="{{ $profileUrl }}" wire:navigate class="hover:underline hover:decoration-line-strong hover:underline-offset-4">{{ $post->authorName }}</a>
                @else
                    {{ $post->authorName }}
                @endif
                @if ($post->isOwn)
                    <span class="ml-1 rounded-full bg-calm-soft px-2 py-0.5 align-middle text-[0.65rem] font-medium tracking-wide text-calm-text uppercase">{{ __('You') }}</span>
                @endif
            </p>
            <p class="mt-0.5 flex items-center gap-1.5 truncate text-xs text-ink-muted">
                <span>{{ '@'.$post->authorHandle }}</span>
                <span aria-hidden="true">&middot;</span>
                @if ($linked)
                    <a href="{{ $postUrl }}" wire:navigate class="hover:text-ink hover:underline hover:underline-offset-4">
                        <time datetime="{{ $published->toIso8601String() }}" title="{{ $published->translatedFormat('l j F Y, H:i') }}">{{ $relative }}</time>
                    </a>
                @else
                    <time datetime="{{ $published->toIso8601String() }}" title="{{ $published->translatedFormat('l j F Y, H:i') }}">{{ $relative }}</time>
                @endif
                @if ($post->editedAt)
                    <x-bu::edited :at="$post->editedAt" />
                @endif
                @if ($audience)
                    <span aria-hidden="true">&middot;</span>
                    <span class="inline-flex items-center gap-1" title="{{ __('Visible to: :audience', ['audience' => $audience['label']]) }}">
                        <x-bu::icon :name="$audience['icon']" class="size-3" />
                        <span class="sr-only">{{ __('Visible to: :audience', ['audience' => $audience['label']]) }}</span>
                    </span>
                @endif
            </p>
        </div>
        <x-bu::safety-menu type="post" :id="$post->id" :handle="$post->authorHandle" :name="$post->authorName" :own="$post->isOwn" class="-mr-2 shrink-0 self-start" />
    </header>

    <div class="mt-3 sm:pl-[3.25rem]">
        @if ($post->wish)
            <p class="mb-2.5"><x-bu::wish-chip :wish="$post->wish" /></p>
        @endif
        @if ($post->title)
            <h2 class="mb-1.5 font-display text-lg leading-snug font-medium text-ink">{{ $post->title }}</h2>
        @endif
        @if (trim($post->body) !== '')
            @if ($linked)
                <x-bu::post-preview :text="$post->body" class="text-[1.0625rem] leading-relaxed text-ink" />
            @else
                <x-bu::prose :text="$post->body" class="text-[1.0625rem] leading-relaxed text-ink" />
            @endif
        @endif

        @if ($post->photoUrl)
            <figure class="mt-3 overflow-hidden rounded-2xl border border-line/70 bg-surface-sunken/50">
                <img src="{{ $post->photoUrl }}" alt="{{ $post->photoAlt }}" loading="{{ $eager || ! $linked ? 'eager' : 'lazy' }}" decoding="async"
                     class="max-h-[32rem] min-h-40 w-full object-cover">
            </figure>
        @endif

        @if ($post->videoUrl)
            <video src="{{ $post->videoUrl }}" controls playsinline preload="{{ $eager || ! $linked ? 'auto' : 'none' }}"
                   @if ($linked && ! $eager) x-data x-intersect.once="$el.preload = 'auto'" @endif
                   aria-label="{{ __('Post video') }}"
                   class="mt-3 max-h-[32rem] w-full rounded-2xl border border-line/70 bg-surface-sunken"></video>
        @endif

        @if ($post->embed)
            <x-bu::video-embed :embed="$post->embed" :thumbnail="$post->embedThumbnailUrl" class="mt-3" />
        @endif

        @if ($post->linkPreview)
            <x-bu::link-preview :card="$post->linkPreview" :image="$post->linkPreviewImageUrl" class="mt-3" />
        @endif

        @if ($post->reactions !== [])
            <ul class="mt-3 flex flex-wrap gap-1.5" aria-label="{{ __('Reactions') }}">
                @foreach ($post->reactions as $key => $count)
                    @php($reaction = config('bu.reactions.'.$key))
                    <li class="inline-flex items-center gap-1.5 rounded-full py-0.5 pr-2.5 pl-2 text-xs {{ $post->myReaction === $key ? 'bg-warm-soft text-warm-text' : 'bg-surface-sunken text-ink-muted' }}"
                        title="{{ __($reaction['label']) }}">
                        <span aria-hidden="true">{{ $reaction['emoji'] }}</span>
                        <span class="tabular-nums">{{ $count }}</span>
                        <span class="sr-only">{{ __($reaction['label']) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        <footer class="-ml-2 mt-2 flex flex-wrap items-center gap-x-1 text-sm text-ink-muted">
            @if ($canReact)
                @php($reactions = config('bu.reactions'))
                @php($mine = $post->myReaction ? $reactions[$post->myReaction] : null)
                <div x-data="buReactions" data-post="{{ $post->id }}" data-default="{{ array_key_first($reactions) }}" data-mine="{{ $post->myReaction }}"
                     x-on:pointerenter="pointerEnter($event)" x-on:pointerleave="pointerLeave($event)"
                     x-on:keydown.escape="escape()" x-on:focusout="focusOut($event)" class="relative">
                    <button type="button" x-ref="trigger" aria-haspopup="true" x-bind:aria-expanded="open"
                            x-on:click="click()" x-on:contextmenu.prevent
                            x-on:pointerdown="pressStart($event)" x-on:pointermove="pressMove($event)"
                            x-on:pointerup="pressEnd()" x-on:pointercancel="pressCancel()"
                            x-on:keydown.arrow-up.prevent="openWithKeys()" x-on:keydown.arrow-down.prevent="openWithKeys()"
                            style="-webkit-touch-callout: none; -webkit-user-select: none; user-select: none; touch-action: manipulation;"
                            class="group inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 transition-colors duration-200 hover:bg-warm-soft/50 {{ $mine ? 'text-warm-text' : 'hover:text-ink' }}">
                        @if ($mine)
                            <span class="w-[1.1rem] text-center text-base leading-none" aria-hidden="true">{{ $mine['emoji'] }}</span>
                            <span>{{ __($mine['label']) }}</span>
                        @else
                            <x-bu::icon name="thumbs-up" class="size-[1.1rem] transition-transform duration-200 group-active:scale-90" />
                            <span>{{ __($reactions[array_key_first($reactions)]['label']) }}</span>
                        @endif
                    </button>
                    <div x-ref="picker" x-show="open" x-cloak role="group" aria-label="{{ __('Choose a reaction') }}"
                         x-transition:enter="transition duration-150 ease-out motion-reduce:transition-none"
                         x-transition:enter-start="translate-y-1 opacity-0 motion-reduce:translate-y-0" x-transition:enter-end="translate-y-0 opacity-100"
                         x-transition:leave="transition duration-100 ease-in motion-reduce:transition-none" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                         x-on:keydown.arrow-right.prevent="move(1)" x-on:keydown.arrow-left.prevent="move(-1)"
                         x-on:keydown.home.prevent="focusEdge(false)" x-on:keydown.end.prevent="focusEdge(true)"
                         class="absolute bottom-full left-0 z-20 mb-1 flex w-max gap-0 sm:gap-0.5 rounded-full border border-line bg-surface p-1 shadow-soft">
                        @foreach ($reactions as $key => $reaction)
                            <button type="button" data-key="{{ $key }}" aria-label="{{ __($reaction['label']) }}" title="{{ __($reaction['label']) }}"
                                    aria-pressed="{{ $post->myReaction === $key ? 'true' : 'false' }}" x-on:click="choose('{{ $key }}')"
                                    class="grid size-10 sm:size-11 place-items-center rounded-full text-[1.6rem] leading-none transition duration-150 hover:scale-125 hover:bg-surface-sunken focus-visible:scale-125 focus-visible:bg-surface-sunken motion-reduce:transition-none motion-reduce:hover:scale-100 motion-reduce:focus-visible:scale-100 {{ $post->myReaction === $key ? 'bg-warm-soft' : '' }}">
                                <span aria-hidden="true">{{ $reaction['emoji'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($linked)
                <a href="{{ $postUrl }}#comments" wire:navigate
                   class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 transition-colors duration-200 hover:bg-calm-soft/60 hover:text-ink">
                    <x-bu::icon name="message" class="size-[1.1rem]" />
                    <span class="tabular-nums">{{ $post->commentCount }}</span>
                    <span class="sr-only">{{ trans_choice(':count comment|:count comments', $post->commentCount) }}</span>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5">
                    <x-bu::icon name="message" class="size-[1.1rem]" />
                    <span class="tabular-nums">{{ $post->commentCount }}</span>
                    <span class="sr-only">{{ trans_choice(':count comment|:count comments', $post->commentCount) }}</span>
                </span>
            @endif

            @if ($canReact && ! $post->isOwn)
                <x-bu::warm-button :sent="$post->warmSent" :name="$post->authorName" action="$wire.thinkingOfYou('{{ $post->id }}')" class="ml-auto" />
            @endif
        </footer>

        @if ($post->isOwn && $post->warmFrom !== [])
            <x-bu::warm-note :names="$post->warmFrom" class="mt-2" />
        @endif
    </div>
</article>

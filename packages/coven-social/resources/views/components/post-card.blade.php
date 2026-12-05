@props(['post'])
@php
    /** @var \Coven\Social\Feed\PostView $post */
    $audience = [
        'public' => ['icon' => 'globe', 'label' => __('Everyone')],
        'followers' => ['icon' => 'users', 'label' => __('Followers')],
        'private' => ['icon' => 'lock', 'label' => __('Just you')],
    ][$post->audience] ?? null;
    $published = $post->publishedAt;
    $relative = $published->diffInHours(now()) < 24
        ? $published->diffForHumans(short: true)
        : ($published->isCurrentYear() ? $published->translatedFormat('j M') : $published->translatedFormat('j M Y'));
@endphp
<article {{ $attributes->class('animate-settle rounded-card border border-line/80 bg-surface px-4 py-4 transition-shadow duration-300 hover:shadow-soft sm:px-5') }}
         aria-labelledby="post-{{ $post->id }}-author">
    <header class="flex items-center gap-3">
        <x-coven::avatar :name="$post->authorName" :url="$post->authorAvatarUrl" :initials="$post->initials()" />
        <div class="min-w-0 flex-1 leading-tight">
            <p id="post-{{ $post->id }}-author" class="truncate text-[0.95rem] font-medium text-ink">
                {{ $post->authorName }}
                @if ($post->isOwn)
                    <span class="ml-1 rounded-full bg-calm-soft px-2 py-0.5 align-middle text-[0.65rem] font-medium tracking-wide text-calm-text uppercase">{{ __('You') }}</span>
                @endif
            </p>
            <p class="mt-0.5 flex items-center gap-1.5 truncate text-xs text-ink-muted">
                <span>{{ '@'.$post->authorHandle }}</span>
                <span aria-hidden="true">&middot;</span>
                <time datetime="{{ $published->toIso8601String() }}" title="{{ $published->translatedFormat('l j F Y, H:i') }}">{{ $relative }}</time>
                @if ($audience)
                    <span aria-hidden="true">&middot;</span>
                    <span class="inline-flex items-center gap-1" title="{{ __('Visible to: :audience', ['audience' => $audience['label']]) }}">
                        <x-coven::icon :name="$audience['icon']" class="size-3" />
                        <span class="sr-only">{{ __('Visible to: :audience', ['audience' => $audience['label']]) }}</span>
                    </span>
                @endif
            </p>
        </div>
    </header>

    <div class="mt-3 sm:pl-[3.25rem]">
        @if ($post->title)
            <h2 class="mb-1.5 font-display text-lg leading-snug font-medium text-ink">{{ $post->title }}</h2>
        @endif
        <p class="text-[1.0625rem] leading-relaxed break-words whitespace-pre-line text-ink">{{ $post->body }}</p>
    </div>
</article>

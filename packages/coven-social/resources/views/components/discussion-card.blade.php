@props(['item'])
@php
    /** @var \Coven\Social\Feed\DiscussionView $item */
    $style = \Coven\Social\Support\GroupStyle::for($item->groupSlug, $item->groupIcon);
    $url = route('coven.groups.discussion', ['group' => $item->groupSlug, 'discussion' => $item->id]);
@endphp
<article {{ $attributes->class('group/card animate-settle relative rounded-card border border-line/80 bg-surface-sunken/40 px-4 py-4 transition duration-300 hover:border-line-strong/70 hover:bg-surface hover:shadow-soft sm:px-5') }}
         aria-labelledby="discussion-{{ $item->id }}-title">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('coven.groups.show', ['group' => $item->groupSlug]) }}" wire:navigate
           class="relative z-10 inline-flex min-w-0 items-center gap-1.5 rounded-full py-1 pr-3 pl-1 text-xs font-medium ring-1 ring-line/70 transition-colors hover:ring-line-strong {{ $style['tint'] }}">
            <span class="inline-flex size-5 items-center justify-center overflow-hidden rounded-full bg-surface/70">
                @if ($style['image'])
                    <img src="{{ $style['image'] }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                @else
                    <x-coven::icon :name="$style['icon']" class="size-3" />
                @endif
            </span>
            <span class="truncate">{{ $item->groupName }}</span>
        </a>
        <span class="flex shrink-0 items-center gap-1">
            <span class="text-[0.7rem] font-medium tracking-wide text-ink-faint uppercase">{{ __('Group discussion') }}</span>
            @unless ($item->isOwn)
                <x-coven::safety-menu type="discussion" :id="$item->id" :handle="$item->author->handle"
                    :name="$item->author->getRelation('user')?->getAttribute('name') ?: $item->author->handle" class="relative z-10 -my-2 -mr-2" />
            @endunless
        </span>
    </div>

    <h2 id="discussion-{{ $item->id }}-title" class="mt-3 font-display text-lg leading-snug font-medium text-ink">
        <a href="{{ $url }}" wire:navigate class="after:absolute after:inset-0 after:rounded-card focus-visible:outline-none">{{ $item->title }}</a>
    </h2>
    @if ($item->wish)
        <p class="mt-2"><x-coven::wish-chip :wish="$item->wish" /></p>
    @endif
    @if ($item->excerpt !== '')
        <p class="mt-1.5 line-clamp-3 text-[0.975rem] leading-relaxed text-ink-muted">{{ $item->excerpt }}</p>
    @endif

    <div class="mt-3.5 flex items-center justify-between gap-3">
        <x-coven::author :profile="$item->author" :viewable="$item->authorViewable" :time="$item->createdAt" :is-you="$item->isOwn" class="relative z-10" />
        <span class="inline-flex shrink-0 items-center gap-3 text-sm text-ink-muted">
            <span class="inline-flex items-center gap-1.5" title="{{ trans_choice(':count reply|:count replies', $item->replyCount) }}">
                <x-coven::icon name="message" class="size-4" />
                <span class="tabular-nums">{{ $item->replyCount }}</span>
                <span class="sr-only">{{ trans_choice(':count reply|:count replies', $item->replyCount) }}</span>
            </span>
            <span class="hidden items-center gap-1 font-medium text-calm-text transition-transform duration-200 group-hover/card:translate-x-0.5 sm:inline-flex" aria-hidden="true">
                {{ __('Open discussion') }} <span>&rarr;</span>
            </span>
        </span>
    </div>
</article>

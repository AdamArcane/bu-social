<div>
    <div class="px-4 pt-5 sm:px-0 lg:pt-8">
        <a href="{{ route('bu.home') }}" wire:navigate
           class="-ml-2 inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
            <x-bu::icon name="arrow-left" class="size-4" /> {{ __('Home') }}
        </a>
        <h1 class="sr-only">{{ __('Post by :name', ['name' => $item->authorName]) }}</h1>
    </div>

    <div class="space-y-4 px-3 pt-3 sm:px-0">
        <x-bu::post-card :post="$item" :can-react="$canReact" :linked="false" />

        <section id="comments" aria-labelledby="comments-heading" class="scroll-mt-24 space-y-3">
            <h2 id="comments-heading" class="px-1 pt-1 text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">
                {{ trans_choice('{0} Comments|{1} 1 comment|[2,*] :count comments', $total) }}
            </h2>

            @if ($item->wish && ! $item->isOwn)
                <x-bu::wish-note :wish="$item->wish" :name="$item->authorName" />
            @elseif ($item->isOwn && $item->audience !== 'private')
                <div class="flex flex-wrap items-center gap-1.5 px-1" role="group" aria-label="{{ __('What would help?') }}">
                    <span class="mr-1 text-xs text-ink-muted">{{ __('What would help?') }}</span>
                    @foreach ($wishes as $option)
                        <button type="button" wire:click="setWish('{{ $option->value }}')" aria-pressed="{{ $item->wish === $option ? 'true' : 'false' }}"
                                @class([
                                    'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors duration-200',
                                    $option->tint().' border-transparent' => $item->wish === $option,
                                    'border-line text-ink-muted hover:border-line-strong hover:text-ink' => $item->wish !== $option,
                                ])>
                            <x-bu::icon :name="$option->icon()" class="size-3.5" /> {{ $option->label() }}
                        </button>
                    @endforeach
                </div>
            @endif

            @if ($comments->isEmpty())
                <p class="px-1 text-[0.95rem] text-ink-muted">{{ __('No comments yet. Yours could be the first.') }}</p>
            @else
                <ol class="space-y-2.5">
                    @foreach ($comments as $comment)
                        <li wire:key="comment-{{ $comment->getKey() }}" class="animate-settle rounded-card border border-line/70 bg-surface px-4 py-3.5 sm:px-5">
                            <x-bu::author :profile="$comment->actor" :viewable="isset($viewableAuthors[$comment->actor_profile_id])" :time="$comment->created_at" :is-you="$comment->actor_profile_id === $viewerId" :edited="$comment->edited_at ? \Illuminate\Support\Carbon::parse($comment->edited_at) : null" />
                            <x-bu::comment-body :comment="$comment" :editing="$editingComment === $comment->getKey()" :embed="$editEmbed" />
                            @if ($canComment && $editingComment !== $comment->getKey())
                                <div class="mt-1.5 flex items-center gap-1 sm:pl-[2.1rem]">
                                    <button type="button" wire:click="replyToComment('{{ $comment->getKey() }}')"
                                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                                        <x-bu::icon name="reply" class="size-3.5" /> {{ __('Reply') }}
                                    </button>
                                    @if ($comment->actor_profile_id === $viewerId)
                                        <button type="button" wire:click="startEditing('{{ $comment->getKey() }}')"
                                                class="inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                                            <x-bu::icon name="pen" class="size-3.5" /> {{ __('Edit') }}
                                        </button>
                                    @endif
                                </div>
                            @endif

                            @if (isset($replies[$comment->getKey()]))
                                <ol class="mt-3 space-y-3 border-l-2 border-line/70 pl-4 sm:ml-[2.6rem]">
                                    @foreach ($replies[$comment->getKey()] as $answer)
                                        <li wire:key="reply-{{ $answer->getKey() }}" class="animate-settle">
                                            <x-bu::author :profile="$answer->actor" :viewable="isset($viewableAuthors[$answer->actor_profile_id])" :time="$answer->created_at" :is-you="$answer->actor_profile_id === $viewerId" :edited="$answer->edited_at ? \Illuminate\Support\Carbon::parse($answer->edited_at) : null" />
                                            <x-bu::comment-body :comment="$answer" size="reply" :editing="$editingComment === $answer->getKey()" :embed="$editEmbed" />
                                            @if ($canComment && $answer->actor_profile_id === $viewerId && $editingComment !== $answer->getKey())
                                                <div class="mt-1 sm:pl-[2.1rem]">
                                                    <button type="button" wire:click="startEditing('{{ $answer->getKey() }}')"
                                                            class="inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                                                        <x-bu::icon name="pen" class="size-3.5" /> {{ __('Edit') }}
                                                    </button>
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif

            @if ($canComment)
                <div x-data x-on:bu-reply-focus.window="$nextTick(() => { const el = document.getElementById('reply-body'); el?.focus({ preventScroll: true }); el?.scrollIntoView({ behavior: 'smooth', block: 'center' }) })">
                    @if ($replyingTo)
                        <div class="mb-2 flex items-center justify-between gap-3 rounded-full bg-calm-soft/60 py-1.5 pr-1.5 pl-4 text-sm text-calm-text">
                            <span class="truncate">{{ __('Replying to :name', ['name' => $replyingTo->actor?->user?->name ?? $replyingTo->actor?->handle]) }}</span>
                            <button type="button" wire:click="cancelReplyTo" class="rounded-full px-3 py-1 text-xs font-medium transition-colors hover:bg-surface/70">{{ __('Cancel') }}</button>
                        </div>
                    @endif
                    <x-bu::reply-form :embed="$replyEmbed" :label="$replyingTo ? __('Write a reply') : __('Write a comment')"
                                         :placeholder="$replyingTo ? __('Add something kind or useful…') : ($item->wish?->replyPrompt() ?? __('Say something kind…'))" />
                </div>
            @endif
        </section>
    </div>
</div>

<x-slot:aside>
    <section class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('A gentle space') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ __('Comments are seen by anyone who can see this post. Reply to someone to keep a conversation together.') }}</p>
    </section>
</x-slot:aside>

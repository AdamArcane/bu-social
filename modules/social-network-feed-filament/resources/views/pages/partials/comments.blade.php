<x-filament::section>
    <h2 class="text-base font-semibold">{{ __('Comments') }}</h2>

    <form wire:submit="submitComment" class="mt-3 flex flex-col gap-2">
        @if ($replyTo)
            @php($parent = $comments->firstWhere('id', $replyTo))
            <div class="flex flex-wrap items-center gap-2">
                <span>{{ $parent ? __('Replying to :handle', ['handle' => '@'.$parent->actor->handle]) : __('Replying to a comment') }}</span>
                <x-filament::button size="sm" color="gray" wire:click="$set('replyTo', null)">{{ __('Cancel reply') }}</x-filament::button>
            </div>
        @endif
        <label for="feed-comment-body">{{ $replyTo ? __('Write a reply') : __('Write a comment') }}</label>
        <textarea id="feed-comment-body" wire:model="commentBody" rows="3"
            maxlength="{{ config('social-network-engagement.comment_max_length', 10000) }}" required
            class="w-full rounded-lg border border-gray-500 bg-transparent p-2"></textarea>
        @error('commentBody')
            <p class="text-sm text-danger-600" role="alert">{{ $message }}</p>
        @enderror
        @error('replyTo')
            <p class="text-sm text-danger-600" role="alert">{{ $message }}</p>
        @enderror
        <div><x-filament::button type="submit">{{ $replyTo ? __('Post reply') : __('Post comment') }}</x-filament::button></div>
    </form>

    <ul class="mt-4 space-y-4">
        @forelse ($comments as $comment)
            <li wire:key="comment-{{ $comment->getKey() }}">
                <p class="font-semibold">{{ '@'.$comment->actor->handle }}</p>
                <p class="whitespace-pre-wrap wrap-break-word">{{ $comment->body }}</p>
                <x-filament::button size="sm" color="gray" wire:click="$set('replyTo', '{{ $comment->getKey() }}')"
                    x-on:click="document.getElementById('feed-comment-body').focus()">
                    {{ __('Reply') }}
                </x-filament::button>
                @if ($replies->has($comment->getKey()))
                    <ul class="mt-2 space-y-3 border-s ps-4" aria-label="{{ __('Replies') }}">
                        @foreach ($replies->get($comment->getKey()) as $reply)
                            <li wire:key="reply-{{ $reply->getKey() }}">
                                <p class="font-semibold">{{ '@'.$reply->actor->handle }}</p>
                                <p class="whitespace-pre-wrap wrap-break-word">{{ $reply->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @empty
            <li class="coven-muted">{{ __('No comments yet.') }}</li>
        @endforelse
    </ul>

    @if ($comments->hasPages())
        <x-filament::pagination :paginator="$comments" />
    @endif
</x-filament::section>

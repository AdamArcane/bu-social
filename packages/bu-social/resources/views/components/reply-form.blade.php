@props(['label' => __('Write a reply'), 'placeholder' => __('Add something kind or useful…'), 'embed' => null])
<form wire:submit="postReply" class="rounded-card border border-line/80 bg-surface p-3 transition-shadow focus-within:border-calm/60 focus-within:shadow-soft sm:p-4"
      x-data>
    <x-bu::format-bar for="reply-body" class="mb-1.5 border-b border-line/70 pb-1.5" />
    <x-bu::editor id="reply-body" model="reply" :label="$label" :placeholder="$placeholder" :max="2000"
                  x-on:keydown.meta.enter="$el.closest('form').requestSubmit()" x-on:keydown.ctrl.enter="$el.closest('form').requestSubmit()"
                  class="max-h-80 min-h-[3.25rem] overflow-y-auto px-1 py-1 text-[1rem] leading-relaxed text-ink focus:outline-none" />
    @error('reply')
        <p id="reply-error" role="alert" class="px-1 pt-1 text-sm text-warm-text">{{ $message }}</p>
    @enderror
    <x-bu::video-field class="mt-2" id="reply-video" model="replyVideo" add="addReplyVideo" remove="removeReplyVideo" :embed="$embed" />
    <div class="mt-2 flex items-center gap-3">
        <span class="ml-auto text-xs text-ink-faint" x-show="$wire.reply.length > 1800" x-cloak x-text="(2000 - $wire.reply.length) + ' {{ __('characters left') }}'"></span>
        <button type="submit" x-bind:disabled="$wire.reply.trim() === ''" wire:loading.attr="disabled" wire:target="postReply"
                class="inline-flex items-center gap-2 rounded-full bg-action px-4 py-1.5 text-sm font-medium text-on-ink transition-[background-color,opacity] duration-200 hover:bg-action/90 disabled:cursor-not-allowed disabled:opacity-40">
            <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="postReply" />
            {{ __('Reply') }}
        </button>
    </div>
</form>

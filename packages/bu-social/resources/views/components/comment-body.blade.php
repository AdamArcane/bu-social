@props(['comment', 'editing' => false, 'size' => 'comment', 'embed' => null])
{{-- A comment's words, or the inline editor for them when its writer is changing it. --}}
@if ($editing)
    <form wire:submit="saveEdit" class="mt-2 sm:pl-[2.6rem]" x-data>
        <x-bu::format-bar for="edit-body" class="mb-1.5 border-b border-line/70 pb-1.5" />
        <x-bu::editor id="edit-body" model="editBody" :value="$comment->body" :label="__('Edit your comment')" :placeholder="__('Say something kind…')" :max="2000"
                      x-on:keydown.meta.enter="$el.closest('form').requestSubmit()" x-on:keydown.ctrl.enter="$el.closest('form').requestSubmit()"
                      class="max-h-80 min-h-[3.25rem] overflow-y-auto rounded-xl border border-line px-3 py-2 text-[1rem] leading-relaxed text-ink focus:border-calm focus:outline-none" />
        @error('editBody')
            <p role="alert" class="pt-1 text-sm text-warm-text">{{ $message }}</p>
        @enderror
        <x-bu::video-field class="mt-2" id="edit-video" model="editVideo" add="addEditVideo" remove="removeEditVideo" :embed="$embed" />
        <div class="mt-2 flex items-center gap-2">
            <button type="button" wire:click="cancelEditing" class="ml-auto rounded-full px-3 py-1.5 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">{{ __('Cancel') }}</button>
            <button type="submit" x-bind:disabled="$wire.editBody.trim() === ''" wire:loading.attr="disabled" wire:target="saveEdit"
                    class="inline-flex items-center gap-2 rounded-full bg-action px-4 py-1.5 text-sm font-medium text-on-ink transition-[background-color,opacity] duration-200 hover:bg-action/90 disabled:cursor-not-allowed disabled:opacity-40">
                <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="saveEdit" />
                {{ __('Save') }}
            </button>
        </div>
    </form>
@else
    <x-bu::prose :text="$comment->body" :class="'mt-2 leading-relaxed text-ink sm:pl-[2.6rem] '.($size === 'reply' ? 'text-[0.96rem]' : 'text-[0.98rem]')" />
    @if ($stored = \bu\Social\Embeds\Embed::fromModel($comment))
        <x-bu::video-embed :embed="$stored" :thumbnail="$comment->embed_thumbnail_path ? route('bu.comment.video-thumbnail', ['comment' => $comment->getKey()]) : null" class="mt-3 sm:ml-[2.6rem]" />
    @endif
@endif

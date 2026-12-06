@props(['label' => __('Write a reply'), 'placeholder' => __('Add something kind or useful…')])
<form wire:submit="postReply" class="rounded-card border border-line/80 bg-surface p-3 transition-shadow focus-within:border-calm/60 focus-within:shadow-soft sm:p-4"
      x-data="{ body: @entangle('reply') }">
    <label for="reply-body" class="sr-only">{{ $label }}</label>
    <textarea id="reply-body" wire:model="reply" x-model="body" rows="2" maxlength="2000"
              x-on:keydown.meta.enter="$el.form.requestSubmit()" x-on:keydown.ctrl.enter="$el.form.requestSubmit()"
              x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 320) + 'px'"
              placeholder="{{ $placeholder }}"
              @error('reply') aria-invalid="true" aria-describedby="reply-error" @enderror
              class="block w-full resize-none border-0 bg-transparent px-1 py-1 text-[1rem] leading-relaxed text-ink placeholder:text-ink-faint focus:ring-0 focus:outline-none"></textarea>
    @error('reply')
        <p id="reply-error" role="alert" class="px-1 pt-1 text-sm text-warm-text">{{ $message }}</p>
    @enderror
    <div class="mt-2 flex items-center justify-between gap-3">
        <span class="text-xs text-ink-faint" x-show="body.length > 1800" x-cloak x-text="(2000 - body.length) + ' {{ __('characters left') }}'"></span>
        <span x-show="body.length <= 1800"></span>
        <button type="submit" x-bind:disabled="body.trim() === ''" wire:loading.attr="disabled" wire:target="postReply"
                class="inline-flex items-center gap-2 rounded-full bg-action px-4 py-1.5 text-sm font-medium text-on-ink transition-[background-color,opacity] duration-200 hover:bg-action/90 disabled:cursor-not-allowed disabled:opacity-40">
            <x-coven::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="postReply" />
            {{ __('Reply') }}
        </button>
    </div>
</form>

@props(['text', 'plain' => false])

<div {{ $attributes }} x-data="{ expanded: false, overflows: false }" x-id="['post-text']">
    <div x-ref="preview" x-bind:id="$id('post-text')" tabindex="-1"
         x-bind:style="{
             maxHeight: expanded ? null : '8lh',
             overflow: expanded ? null : 'clip',
             maskImage: !expanded && overflows ? 'linear-gradient(to bottom, black calc(100% - 1.5lh), transparent)' : null,
         }"
         x-on:focusin="if (!expanded && $event.target.getBoundingClientRect().bottom > $el.getBoundingClientRect().bottom) expanded = true">
        <div x-resize="if (!expanded) overflows = $refs.preview.scrollHeight > $refs.preview.clientHeight">
            @if ($plain)
                <p x-show="!expanded" class="bu-prose">{{ app(\bu\Social\Support\Markup::class)->plain($text) }}</p>
                <x-bu::prose :text="$text" x-cloak x-show="expanded" />
            @else
                <x-bu::prose :text="$text" />
            @endif
        </div>
    </div>
    <button type="button" x-cloak x-show="overflows && !expanded"
            x-bind:aria-controls="$id('post-text')" x-bind:aria-expanded="expanded"
            x-on:click="expanded = true; $nextTick(() => $refs.preview.focus({ preventScroll: true }))"
            class="mt-1 cursor-pointer rounded-sm text-sm font-medium text-calm-text underline decoration-from-font underline-offset-4">
        {{ __('Read more') }}
    </button>
</div>

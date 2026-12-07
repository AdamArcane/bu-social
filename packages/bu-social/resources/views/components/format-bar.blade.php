@props(['for'])
@php
    // action => [label, shortcut key]. Bold, italic and link also answer to Ctrl/Cmd + the key, from inside the textarea.
    $tools = [
        'bold' => [__('Bold'), 'B'],
        'italic' => [__('Italic'), 'I'],
        'heading' => [__('Heading'), null],
        'quote' => [__('Quote'), null],
        'bullet' => [__('Bulleted list'), null],
        'numbered' => [__('Numbered list'), null],
        'link' => [__('Link'), 'K'],
    ];
    $icons = ['bullet' => 'list', 'numbered' => 'list-ordered'];
    $categories = [
        'recent' => __('Recently used'), 'smileys' => __('Smileys'), 'gestures' => __('People and gestures'), 'hearts' => __('Hearts'),
        'nature' => __('Nature'), 'food' => __('Food and drink'), 'activities' => __('Activities'), 'places' => __('Places'),
        'objects' => __('Objects'), 'symbols' => __('Symbols'),
    ];
    $button = 'inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-ink-muted transition-colors duration-150 hover:bg-surface-sunken hover:text-ink focus-visible:outline-2 sm:size-8';
@endphp
{{-- Types the post's Markdown into the textarea named by `for`. mousedown is cancelled so the textarea keeps its focus and selection. --}}
<div {{ $attributes->class('relative flex items-center gap-1') }} x-data="buFormatBar(@js($for))" x-on:click.outside="open = false">
    <div role="toolbar" aria-label="{{ __('Formatting') }}" aria-controls="{{ $for }}"
         class="-ml-1 flex min-w-0 items-center gap-0.5 overflow-x-auto py-0.5 pl-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        @foreach ($tools as $action => [$label, $key])
            <button type="button" x-on:mousedown.prevent x-on:click="run('{{ $action }}')"
                    x-bind:title="tip(@js($label), @js($key))" aria-label="{{ $label }}" @if ($key) aria-keyshortcuts="Control+{{ $key }} Meta+{{ $key }}" @endif
                    class="{{ $button }}">
                <x-bu::icon :name="$icons[$action] ?? $action" class="size-[1.05rem]" />
            </button>
        @endforeach
    </div>

    <span class="h-4 w-px shrink-0 bg-line" aria-hidden="true"></span>

    <button type="button" x-ref="emojiButton" x-on:mousedown.prevent x-on:click="toggleEmoji()"
            aria-haspopup="dialog" x-bind:aria-expanded="open" title="{{ __('Emoji') }}" aria-label="{{ __('Emoji') }}"
            x-bind:class="open && 'bg-surface-sunken text-ink'"
            class="{{ $button }}">
        <x-bu::icon name="smile" class="size-[1.05rem]" />
    </button>

    <div x-cloak x-show="open" role="dialog" aria-label="{{ __('Choose an emoji') }}"
         x-on:keydown.escape.stop="closeEmoji()" x-on:keydown="moveInGrid($event)"
         x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-bind:class="dropUp ? 'bottom-full mb-2' : 'top-full mt-2'"
         class="absolute right-0 z-40 w-80 max-w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-lift">
        <div role="group" aria-label="{{ __('Emoji categories') }}" class="flex gap-0.5 overflow-x-auto border-b border-line/70 px-1.5 py-1.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <template x-for="key in tabs" x-bind:key="key">
                <button type="button" x-on:click="category = key; $nextTick(() => $refs.grid.scrollTop = 0)"
                        x-bind:aria-pressed="category === key" x-bind:aria-label="@js($categories)[key]" x-bind:title="@js($categories)[key]"
                        x-bind:class="category === key ? 'bg-calm-soft' : 'hover:bg-surface-sunken'"
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-lg leading-none transition-colors">
                    <span aria-hidden="true" x-text="tabIcon(key)"></span>
                </button>
            </template>
        </div>
        <div x-ref="grid" role="group" x-bind:aria-label="@js($categories)[category]" class="grid max-h-56 grid-cols-8 gap-0.5 overflow-y-auto overscroll-contain p-1.5">
            <template x-for="glyph in glyphs" x-bind:key="category + glyph">
                <button type="button" x-on:click="pick(glyph)" x-text="glyph"
                        class="inline-flex aspect-square items-center justify-center rounded-lg text-[1.35rem] leading-none transition-colors hover:bg-surface-sunken focus-visible:outline-2 active:scale-90"></button>
            </template>
        </div>
    </div>
</div>

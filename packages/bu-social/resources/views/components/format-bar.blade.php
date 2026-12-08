@props(['for'])
@php
    // action => [label, shortcut key]. Bold, italic and link also answer to Ctrl/Cmd + the key, from inside the editor.
    $tools = [
        'bold' => [__('Bold'), 'B'],
        'italic' => [__('Italic'), 'I'],
        'bullet' => [__('Bulleted list'), null],
        'numbered' => [__('Numbered list'), null],
        'quote' => [__('Quote'), null],
        'link' => [__('Link'), 'K'],
    ];
    $icons = ['bullet' => 'list', 'numbered' => 'list-ordered'];
    $categories = [
        'recent' => __('Recently used'), 'smileys' => __('Smileys'), 'gestures' => __('People and gestures'), 'hearts' => __('Hearts'),
        'nature' => __('Nature'), 'food' => __('Food and drink'), 'activities' => __('Activities'), 'places' => __('Places'),
        'objects' => __('Objects'), 'symbols' => __('Symbols'),
    ];
    $button = 'inline-flex size-9 shrink-0 items-center justify-center rounded-lg transition-colors duration-150 focus-visible:outline-2 sm:size-8';
@endphp
{{-- The formatting bar over an editor named by `for`. mousedown is cancelled so the editor keeps its focus and selection. On a phone, while the writer is typing, it docks to the bottom of the visible area, above the keyboard. --}}
<div {{ $attributes }} x-data="buFormatBar(@js($for))" x-on:click.outside="open = false" x-bind:style="docked ? `min-height: ${dockedHeight}px` : ''">
    <div x-ref="bar"
         x-bind:class="docked ? 'fixed inset-x-0 z-40 border-t border-line bg-surface px-3 py-1.5' : 'relative'"
         x-bind:style="docked ? `bottom: ${keyboardHeight}px` : ''"
         class="flex flex-col gap-1.5">
        <div class="flex items-center gap-1">
            <div role="toolbar" aria-label="{{ __('Formatting') }}" aria-controls="{{ $for }}"
                 class="-ml-1 flex min-w-0 items-center gap-0.5 overflow-x-auto py-0.5 pl-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($tools as $action => [$label, $key])
                    <button type="button" x-on:mousedown.prevent x-on:click="run('{{ $action }}')"
                            x-bind:title="tip(@js($label), @js($key))" aria-label="{{ $label }}" @if ($key) aria-keyshortcuts="Control+{{ $key }} Meta+{{ $key }}" @endif
                            x-bind:aria-pressed="!!active['{{ $action }}']"
                            x-bind:class="active['{{ $action }}'] ? 'bg-calm-soft text-calm-text' : 'text-ink-muted hover:bg-surface-sunken hover:text-ink'"
                            class="{{ $button }}">
                        <x-bu::icon :name="$icons[$action] ?? $action" class="size-[1.05rem]" />
                    </button>
                @endforeach
            </div>

            <span class="h-4 w-px shrink-0 bg-line" aria-hidden="true"></span>

            <button type="button" x-ref="emojiButton" x-on:mousedown.prevent x-on:click="toggleEmoji()"
                    aria-haspopup="dialog" x-bind:aria-expanded="open" title="{{ __('Emoji') }}" aria-label="{{ __('Emoji') }}"
                    x-bind:class="open ? 'bg-surface-sunken text-ink' : 'text-ink-muted hover:bg-surface-sunken hover:text-ink'"
                    class="{{ $button }}">
                <x-bu::icon name="smile" class="size-[1.05rem]" />
            </button>
        </div>

        {{-- The address of a link: asked for here rather than typed into the post. --}}
        <div x-cloak x-show="linkOpen" x-on:keydown.escape.stop="closeLink()" role="group" aria-label="{{ __('Add a link') }}"
              x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
              class="flex items-center gap-1.5">
            <label for="{{ $for }}-url" class="sr-only">{{ __('Web address') }}</label>
            <input id="{{ $for }}-url" x-ref="url" x-model="url" type="text" inputmode="url" autocapitalize="off" autocomplete="off" spellcheck="false"
                   placeholder="{{ __('Paste a web address') }}"
                   x-on:keydown.enter.prevent="applyLink()" x-bind:aria-invalid="linkInvalid" aria-describedby="{{ $for }}-url-error"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-canvas/50 px-3 py-1.5 text-sm text-ink placeholder:text-ink-faint focus:border-calm focus:ring-2 focus:ring-calm/25 focus:outline-none aria-invalid:border-warm-text">
            <button type="button" x-on:click="applyLink()" class="shrink-0 rounded-full bg-action px-3.5 py-1.5 text-sm font-medium text-on-ink transition-colors hover:bg-action-hover">{{ __('Add link') }}</button>
            <button type="button" x-show="linkExists" x-on:click="removeLink()" class="shrink-0 rounded-full px-2.5 py-1.5 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink">{{ __('Remove') }}</button>
            <button type="button" x-on:click="closeLink()" class="shrink-0 rounded-full px-2.5 py-1.5 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink">{{ __('Cancel') }}</button>
        </div>
        <p id="{{ $for }}-url-error" x-cloak x-show="linkOpen && linkInvalid" role="alert" class="text-xs text-warm-text">{{ __('Enter a web address that starts with http:// or https://') }}</p>

    <div x-cloak x-show="open" role="dialog" aria-label="{{ __('Choose an emoji') }}"
         x-on:keydown.escape.stop="closeEmoji()" x-on:keydown="moveInGrid($event)"
         x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-bind:class="dropUp ? 'bottom-full mb-2' : 'top-full mt-2'"
         class="absolute right-0 z-50 w-80 max-w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-lift">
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
</div>

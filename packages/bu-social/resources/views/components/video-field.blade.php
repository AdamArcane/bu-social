@props(['model', 'add', 'remove', 'embed' => null, 'id'])
{{-- A slot may add a neighbour to the "Add a video" button, such as choosing a video file. --}}
{{-- Adding a video to a post or comment: paste its link, then see it as a chip that can be removed.
     The link is checked on the server, so the only video ever kept is one from an allowed site. --}}
<div x-data="{ open: false }" x-on:keydown.escape="open = false" {{ $attributes->class('flex flex-wrap items-center gap-x-1') }}>
    @if ($embed)
        <div x-init="open = false" class="flex basis-full items-center gap-3 rounded-2xl border border-line/80 bg-surface-sunken/50 py-2 pr-2 pl-2.5">
            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-calm-soft text-calm-text"><x-bu::icon name="video" class="size-[1.1rem]" /></span>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block text-sm font-medium text-ink">{{ __(':platform video', ['platform' => $embed->name()]) }}</span>
                <span class="block truncate text-xs text-ink-muted">{{ $embed->canonicalUrl() }}</span>
            </span>
            <button type="button" wire:click="{{ $remove }}"
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-calm"
                    aria-label="{{ __('Remove video') }}">
                <x-bu::icon name="x" class="size-4" />
            </button>
        </div>
    @else
        <button type="button" x-show="! open" x-on:click="open = true; $nextTick(() => $refs.link.focus())"
                class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-full px-2.5 py-1.5 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink focus-visible:outline-2 focus-visible:outline-calm">
            <x-bu::icon name="video" class="size-4" /> {{ __('Add a video') }}
        </button>
        {{ $slot }}
        <div x-cloak x-show="open || @js($errors->has($model.'.link'))" x-transition.opacity.duration.200ms class="basis-full">
            <label for="{{ $id }}" class="block text-xs font-medium text-ink-muted">{{ __('Video link') }} <span class="font-normal text-ink-faint">{{ __('from YouTube or Vimeo') }}</span></label>
            <div class="mt-1.5 flex items-center gap-2">
                <input id="{{ $id }}" x-ref="link" type="url" inputmode="url" autocomplete="off" autocapitalize="off" spellcheck="false"
                       wire:model="{{ $model }}.link" wire:keydown.enter.prevent="{{ $add }}"
                       x-on:paste="setTimeout(() => $wire.{{ $add }}(), 0)"
                       placeholder="https://youtu.be/…"
                       @error($model.'.link') aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
                       class="min-w-0 flex-1 rounded-xl border border-line bg-canvas/50 px-3 py-2 text-sm text-ink placeholder:text-ink-faint focus:border-calm focus:ring-2 focus:ring-calm/25 focus:outline-none">
                <button type="button" wire:click="{{ $add }}" wire:loading.attr="disabled" wire:target="{{ $add }}"
                        class="inline-flex shrink-0 items-center rounded-full border border-line px-3.5 py-2 text-sm font-medium text-calm-text transition-colors hover:border-calm hover:bg-calm-soft/60 disabled:opacity-50">{{ __('Add') }}</button>
                <button type="button" x-on:click="open = false; $wire.{{ $model }}.link = ''"
                        class="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink" aria-label="{{ __('Cancel') }}">
                    <x-bu::icon name="x" class="size-4" />
                </button>
            </div>
            @error($model.'.link') <p id="{{ $id }}-error" role="alert" class="mt-1.5 text-sm text-warm-text">{{ $message }}</p> @enderror
        </div>
    @endif
</div>

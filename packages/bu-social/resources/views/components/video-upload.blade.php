@props(['model', 'name' => null, 'seconds' => null, 'kept' => false])
@php
    $length = $seconds === null ? null : sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
@endphp
{{-- The state of a video file being added to a post: sending (with progress), kept (with a way to
     take it out), or refused (with why). The page's own scope holds the sending state and the
     browser's first look at the type and size; the server checks all of it again, and the length,
     which the browser cannot read without loading the file. --}}
<div {{ $attributes }}>
    <div x-show="videoUploading" x-cloak role="status" class="flex items-center gap-3 rounded-2xl border border-line/80 bg-surface-sunken/50 px-3 py-2.5">
        <x-bu::icon name="loader" class="size-4 shrink-0 animate-spin text-calm-text" />
        <span class="min-w-0 flex-1">
            <span class="block text-sm text-ink">{{ __('Adding your video…') }} <span class="tabular-nums text-ink-muted" x-text="Math.round(videoProgress) + '%'"></span></span>
            <span class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-line/70">
                <span class="block h-full rounded-full bg-calm transition-[width] duration-200 ease-[var(--ease-calm)]" x-bind:style="'width:' + videoProgress + '%'"></span>
            </span>
        </span>
        <button type="button" x-on:click="cancelVideo()" class="shrink-0 rounded-full px-3 py-1.5 text-sm font-medium text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink">{{ __('Cancel') }}</button>
    </div>

    @if ($kept)
        <div x-show="! videoUploading" class="flex items-center gap-3 rounded-2xl border border-line/80 bg-surface-sunken/50 py-2 pr-2 pl-2.5">
            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-calm-soft text-calm-text"><x-bu::icon name="video" class="size-[1.1rem]" /></span>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block truncate text-sm font-medium text-ink">{{ $name ?? __('Your video') }}</span>
                @if ($length)
                    <span class="block text-xs text-ink-muted">{{ __(':length long', ['length' => $length]) }}</span>
                @endif
            </span>
            <button type="button" wire:click="removeVideoFile"
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-full text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-calm"
                    aria-label="{{ __('Remove video') }}">
                <x-bu::icon name="x" class="size-4" />
            </button>
        </div>
        <p x-show="! videoUploading && length === 0" x-cloak class="mt-2 text-xs text-ink-muted">{{ __('Add a few words to share your video. They also describe it for people who cannot watch it.') }}</p>
    @endif

    <p x-show="videoProblem" x-cloak x-text="videoProblem" role="alert" class="mt-2 text-sm text-warm-text"></p>
    @error($model) <p x-show="! videoProblem && ! videoUploading" role="alert" class="mt-2 text-sm text-warm-text">{{ $message }}</p> @enderror
</div>

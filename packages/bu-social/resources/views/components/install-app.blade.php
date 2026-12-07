{{-- Offered only where the browser can install the site, and never once it is installed. --}}
<div x-data="buInstall" x-on:bu-install-changed.window="sync()" x-cloak x-show="offered || ios">
    <div class="my-1 h-px bg-line"></div>
    <button type="button" x-on:click="install()" role="menuitem" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
        <x-bu::icon name="download" class="size-4 text-ink-muted" /> {{ __('Install the app') }}
    </button>
    <p x-show="hint" x-cloak class="px-3 pb-2 text-xs text-ink-muted">{{ __('In Safari, tap Share, then Add to Home Screen.') }}</p>
</div>

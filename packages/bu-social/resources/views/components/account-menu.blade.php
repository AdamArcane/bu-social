@props(['placement' => 'up'])
@php
    use bu\Social\Support\Navigation;
    use Illuminate\Support\Facades\Route;
    $user = auth()->user();
    $profileUrl = Navigation::ownProfileUrl();
    $settingsUrl = Navigation::settingsUrl();
    $accountUrl = Navigation::accountUrl();
    $adminUrl = Navigation::adminUrl($user);
    $safetyUrl = Navigation::safetySettingsUrl();
    $reports = Navigation::reportsQueue($user);
@endphp
<div x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false" {{ $attributes->class('relative') }}>
    <button type="button" x-ref="trigger"
            x-on:click="open = ! open"
            x-bind:aria-expanded="open"
            aria-haspopup="menu"
            class="flex w-full items-center gap-3 rounded-full p-1.5 text-left transition-colors duration-200 hover:bg-surface-sunken/70 {{ $placement === 'up' ? 'pr-3' : '' }}">
        <x-bu::avatar :name="$user->name" :url="Navigation::ownAvatarUrl()" size="sm" />
        @if ($placement === 'up')
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium text-ink">{{ $user->name }}</span>
            </span>
            <x-bu::icon name="chevron-down" class="size-4 text-ink-faint transition-transform duration-200" x-bind:class="open && 'rotate-180'" />
        @endif
        <span class="sr-only">{{ __('Account menu') }}</span>
    </button>

    <div x-cloak x-show="open"
         x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         role="menu"
         @class([
             'absolute z-50 w-60 rounded-2xl border border-line bg-surface p-1.5 shadow-lift',
             'bottom-full left-0 mb-2 origin-bottom-left' => $placement === 'up',
             'top-full right-0 mt-2 origin-top-right' => $placement === 'down',
         ])>
        <div class="px-3 pt-2 pb-2.5">
            <p class="truncate text-sm font-medium text-ink">{{ $user->name }}</p>
            <p class="truncate text-xs text-ink-muted">{{ $user->email }}</p>
        </div>
        <div class="my-1 h-px bg-line"></div>
        @if ($profileUrl)
            <a href="{{ $profileUrl }}" wire:navigate role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-bu::icon name="user" class="size-4 text-ink-muted" /> {{ __('Your profile') }}
            </a>
        @endif
        @if ($settingsUrl)
            <a href="{{ $settingsUrl }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-bu::icon name="pen" class="size-4 text-ink-muted" /> {{ __('Edit profile') }}
            </a>
        @endif
        @if (Route::has('bu.privacy'))
            <a href="{{ route('bu.privacy') }}" wire:navigate role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-bu::icon name="circle-dot" class="size-4 text-ink-muted" /> {{ __('Privacy and your Circle') }}
            </a>
        @endif
        @if ($accountUrl)
            <a href="{{ $accountUrl }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-bu::icon name="lock" class="size-4 text-ink-muted" /> {{ __('Account & security') }}
            </a>
        @endif
        @if ($safetyUrl)
            <a href="{{ $safetyUrl }}" wire:navigate role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-bu::icon name="ban" class="size-4 text-ink-muted" /> {{ __('Muted and blocked') }}
            </a>
        @endif
        @if ($reports)
            <a href="{{ $reports['url'] }}" wire:navigate role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-bu::icon name="flag" class="size-4 text-ink-muted" />
                <span class="flex-1">{{ __('Reports') }}</span>
                @if ($reports['open'] > 0)
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs font-medium tabular-nums',
                        'bg-warm-soft text-warm-text' => $reports['urgent'] > 0,
                        'bg-surface-sunken text-ink-muted' => $reports['urgent'] === 0,
                    ])>{{ $reports['open'] }}<span class="sr-only"> {{ trans_choice('open report|open reports', $reports['open']) }}</span></span>
                @endif
            </a>
        @endif
        <button type="button" role="menuitem" x-on:click="open = false; $dispatch('bu-about', { opener: $refs.trigger })" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
            <x-bu::icon name="info" class="size-4 text-ink-muted" />
            <span class="flex-1">{{ __('About :brand', ['brand' => config('bu.brand.name')]) }}</span>
            <span class="text-xs tabular-nums text-ink-faint">v{{ app(\bu\Social\Releases\Releases::class)->version() }}</span>
        </button>
        <x-bu::install-app />
        <div class="my-1 h-px bg-line"></div>
        <x-bu::theme-switch compact class="px-1.5 py-1" />
        <div class="my-1 h-px bg-line"></div>
        @if ($adminUrl)
            <a href="{{ $adminUrl }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-bu::icon name="shield" class="size-4 text-ink-muted" /> {{ __('Administration') }}
            </a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" role="menuitem" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-bu::icon name="log-out" class="size-4 text-ink-muted" /> {{ __('Sign out') }}
            </button>
        </form>
    </div>
</div>

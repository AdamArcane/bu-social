@props(['placement' => 'up'])
@php
    use Coven\Social\Support\Navigation;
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
    <button type="button"
            x-on:click="open = ! open"
            x-bind:aria-expanded="open"
            aria-haspopup="menu"
            class="flex w-full items-center gap-3 rounded-full p-1.5 text-left transition-colors duration-200 hover:bg-surface-sunken/70 {{ $placement === 'up' ? 'pr-3' : '' }}">
        <x-coven::avatar :name="$user->name" :url="Navigation::ownAvatarUrl()" size="sm" />
        @if ($placement === 'up')
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium text-ink">{{ $user->name }}</span>
            </span>
            <x-coven::icon name="chevron-down" class="size-4 text-ink-faint transition-transform duration-200" x-bind:class="open && 'rotate-180'" />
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
                <x-coven::icon name="user" class="size-4 text-ink-muted" /> {{ __('Your profile') }}
            </a>
        @endif
        @if ($settingsUrl)
            <a href="{{ $settingsUrl }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-coven::icon name="pen" class="size-4 text-ink-muted" /> {{ __('Edit profile') }}
            </a>
        @endif
        @if (Route::has('coven.privacy'))
            <a href="{{ route('coven.privacy') }}" wire:navigate role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-coven::icon name="circle-dot" class="size-4 text-ink-muted" /> {{ __('Privacy and your Circle') }}
            </a>
        @endif
        @if ($accountUrl)
            <a href="{{ $accountUrl }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-coven::icon name="lock" class="size-4 text-ink-muted" /> {{ __('Account & security') }}
            </a>
        @endif
        @if ($safetyUrl)
            <a href="{{ $safetyUrl }}" wire:navigate role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-coven::icon name="ban" class="size-4 text-ink-muted" /> {{ __('Muted and blocked') }}
            </a>
        @endif
        @if ($reports)
            <a href="{{ $reports['url'] }}" wire:navigate role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-coven::icon name="flag" class="size-4 text-ink-muted" />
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
        @if (config('coven.live.enabled', true))
            {{-- Shown once the live-updates script has read this member's setting. --}}
            <button type="button" role="menuitemcheckbox" x-data="covenLiveSwitch" x-show="$store.covenLive?.available" style="display: none"
                    x-bind:aria-checked="$store.covenLive?.enabled ? 'true' : 'false'" x-bind:aria-busy="$store.covenLive?.busy ? 'true' : 'false'"
                    x-on:click="toggle()"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-coven::icon name="live" class="size-4 text-ink-muted" />
                <span class="min-w-0 flex-1">
                    {{ __('Live updates') }}
                    <span class="block text-xs text-ink-muted" x-text="$store.covenLive?.enabled ? @js(__('New things appear while you are here')) : @js(__('Pages update when you open them'))"></span>
                </span>
                <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition-colors duration-200 motion-reduce:transition-none"
                      x-bind:class="$store.covenLive?.enabled ? 'bg-calm' : 'bg-line-strong'" aria-hidden="true">
                    <span class="absolute top-0.5 left-0.5 size-4 rounded-full bg-surface shadow-soft transition-transform duration-200 ease-[var(--ease-calm)] motion-reduce:transition-none"
                          x-bind:class="$store.covenLive?.enabled && 'translate-x-4'"></span>
                </span>
            </button>
        @endif
        <x-coven::theme-switch class="px-3 py-2" />
        @if ($adminUrl)
            <a href="{{ $adminUrl }}" role="menuitem" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-coven::icon name="shield" class="size-4 text-ink-muted" /> {{ __('Administration') }}
            </a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" role="menuitem" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                <x-coven::icon name="log-out" class="size-4 text-ink-muted" /> {{ __('Sign out') }}
            </button>
        </form>
    </div>
</div>

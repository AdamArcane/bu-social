@props(['type', 'id', 'handle' => '', 'name' => '', 'muted' => false, 'align' => 'right', 'own' => false, 'restrict' => false])
{{--
    The "..." menu on a post, discussion, reply, profile or group: report it, mute or block its
    author, or, for a group, keep its talk out of your feed. On your own post it offers deleting.
    It asks the shell's single safety sheet to act. A slot adds the viewer's own choices above the
    safety items (the profile uses it for Circle and Unfriend), so a profile has one menu only.
--}}
@php
    $payload = ['type' => $type, 'id' => (string) $id, 'handle' => (string) $handle, 'name' => (string) $name];
    $who = $name !== '' ? $name : '@'.$handle;
    $items = match (true) {
        $own => [['edit-post', 'pen', __('Edit post')], ['delete-post', 'trash', __('Delete post')]],
        $type === 'group' => [[$muted ? 'unmute-group' : 'mute-group', $muted ? 'bell' : 'bell-off', $muted ? __('Show in my feed') : __('Mute in my feed')]],
        default => array_values(array_filter([
            ['report', 'flag', $type === 'profile' ? __('Report :name', ['name' => $who]) : __('Report this :noun', ['noun' => __($type)])],
            $handle !== '' ? ['mute', 'bell-off', __('Mute :name', ['name' => $who])] : null,
            $handle !== '' ? ['block', 'ban', __('Block :name', ['name' => $who])] : null,
            $restrict ? ['restrict', 'shield', __('Pause or close account')] : null,
        ])),
    };
@endphp
<div x-data="{ open: false }" x-on:keydown.escape="open = false; $refs.button.focus()" x-on:click.outside="open = false"
     {{ $attributes->class('relative') }}>
    <button type="button" x-ref="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-haspopup="menu"
            class="inline-flex size-9 items-center justify-center rounded-full text-ink-faint transition-colors duration-200 hover:bg-surface-sunken/70 hover:text-ink">
        <svg class="size-[1.15rem]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
        <span class="sr-only">{{ $type === 'group' ? __('Group options') : __('More options') }}</span>
    </button>

    <div x-cloak x-show="open"
         x-transition:enter="transition ease-[var(--ease-calm)] duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         role="menu"
         @class([
             'absolute top-full z-40 mt-1 max-w-[calc(100vw-1.5rem)] rounded-2xl border border-line bg-surface p-1.5 shadow-lift',
             'w-72' => $slot->isNotEmpty(),
             'w-60' => $slot->isEmpty(),
             'right-0 origin-top-right' => $align === 'right',
             'left-0 origin-top-left' => $align === 'left',
         ])>
        @if ($slot->isNotEmpty())
            {{ $slot }}
            <div class="mx-2 my-1.5 border-t border-line" role="separator"></div>
        @endif
        @foreach ($items as [$action, $icon, $label])
            @if ($action === 'edit-post')
                <a href="{{ route('bu.post.edit', ['post' => $id]) }}" wire:navigate role="menuitem"
                   class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-ink transition-colors hover:bg-surface-sunken/70">
                    <x-bu::icon :name="$icon" class="size-4 text-ink-muted" />
                    <span class="truncate">{{ $label }}</span>
                </a>
                @continue
            @endif
            <button type="button" role="menuitem"
                    x-on:click="open = false; @if ($action === 'restrict') Livewire.dispatch('bu-restrict-open') @else $dispatch('bu-safety-opening', { action: @js($action) }); Livewire.dispatch('bu-safety', { action: @js($action), ...@js($payload) }) @endif"
                    @class([
                        'flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm transition-colors',
                        'text-warm-text hover:bg-warm-soft/60' => in_array($action, ['block', 'delete-post', 'restrict'], true),
                        'text-ink hover:bg-surface-sunken/70' => ! in_array($action, ['block', 'delete-post', 'restrict'], true),
                    ])>
                <x-bu::icon :name="$icon" @class(['size-4', 'text-ink-muted' => ! in_array($action, ['block', 'delete-post', 'restrict'], true)]) />
                <span class="truncate">{{ $label }}</span>
            </button>
        @endforeach
    </div>
</div>

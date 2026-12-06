{{-- Appearance: Light, Dark or Device. A radio group, so it reads as one choice to assistive tech. --}}
@props(['compact' => false])
<div x-data="{ theme: document.documentElement.dataset.theme || 'light' }"
     x-on:theme-changed.window="theme = $event.detail"
     {{ $attributes->class('flex items-center justify-between gap-3') }}>
    @unless ($compact)
        <span class="text-sm text-ink" id="theme-switch-label">{{ __('Appearance') }}</span>
    @endunless
    <div role="radiogroup" aria-label="{{ __('Appearance') }}" class="inline-flex rounded-full border border-line bg-surface-sunken/70 p-0.5">
        @foreach (['light' => ['sun', __('Light')], 'dark' => ['moon', __('Dark')], 'system' => ['settings', __('Device')]] as $value => [$icon, $label])
            <button type="button" role="radio" x-bind:aria-checked="theme === '{{ $value }}'"
                    x-on:click="window.covenSetTheme('{{ $value }}')"
                    x-bind:class="theme === '{{ $value }}' ? 'bg-surface text-ink shadow-soft' : 'text-ink-muted hover:text-ink'"
                    class="inline-flex min-h-8 items-center gap-1.5 rounded-full px-2.5 text-xs font-medium transition-colors duration-200"
                    title="{{ $label }}">
                <x-coven::icon :name="$icon" class="size-3.5" />
                <span @class(['sr-only' => $compact])>{{ $label }}</span>
            </button>
        @endforeach
    </div>
</div>

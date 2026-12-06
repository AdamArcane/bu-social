{{-- Appearance: Light, Dark or Device. A radio group, so it reads as one choice to assistive tech.
     Compact drops the visible label and the words, leaving three icons that share the full width. --}}
@props(['compact' => false])
<div x-data="{ theme: document.documentElement.dataset.theme || 'light' }"
     x-on:theme-changed.window="theme = $event.detail"
     {{ $attributes->class(['flex items-center gap-3', 'justify-between' => ! $compact]) }}>
    @unless ($compact)
        <span class="text-sm text-ink">{{ __('Appearance') }}</span>
    @endunless
    <div role="radiogroup" aria-label="{{ __('Appearance') }}"
         @class([
             'rounded-full border border-line bg-surface-sunken/70 p-0.5',
             'grid w-full grid-cols-3' => $compact,
             'inline-flex' => ! $compact,
         ])>
        @foreach (['light' => ['sun', __('Light')], 'dark' => ['moon', __('Dark')], 'system' => ['device', __('Device')]] as $value => [$icon, $label])
            <button type="button" role="radio" x-bind:aria-checked="theme === '{{ $value }}'"
                    x-on:click="window.covenSetTheme('{{ $value }}')"
                    x-bind:class="theme === '{{ $value }}' ? 'bg-surface text-ink shadow-soft' : 'text-ink-muted hover:text-ink'"
                    @class([
                        'inline-flex items-center justify-center rounded-full font-medium transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-calm/40',
                        'h-9 w-full' => $compact,
                        'min-h-8 gap-1.5 px-2.5 text-xs' => ! $compact,
                    ])
                    title="{{ $label }}">
                <x-coven::icon :name="$icon" @class(['size-4' => $compact, 'size-3.5' => ! $compact]) />
                <span @class(['sr-only' => $compact])>{{ $label }}</span>
            </button>
        @endforeach
    </div>
</div>

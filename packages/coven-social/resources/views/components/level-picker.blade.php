@props(['model', 'levels', 'label', 'counts' => [], 'saved' => false])
@php
    /** @var list<\Coven\Social\Privacy\Level> $levels */
    $group = 'level-'.$model;
@endphp
<fieldset {{ $attributes->class('space-y-2') }}>
    <legend class="sr-only">{{ $label }}</legend>
    @foreach ($levels as $level)
        @php $id = $group.'-'.$level->value; @endphp
        <label for="{{ $id }}"
               class="group relative flex cursor-pointer items-start gap-3.5 rounded-2xl border border-line bg-surface px-4 py-3.5 transition-[border-color,background-color,box-shadow] duration-200 hover:border-line-strong has-[:checked]:border-calm has-[:checked]:bg-calm-soft/50 has-[:checked]:shadow-soft has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-calm/40">
            <input id="{{ $id }}" type="radio" name="{{ $group }}" value="{{ $level->value }}" wire:model.live="{{ $model }}" class="peer sr-only">
            <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-surface-sunken text-ink-muted transition-colors group-has-[:checked]:bg-calm group-has-[:checked]:text-on-ink">
                <x-coven::icon :name="$level->icon()" class="size-4" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="flex items-baseline justify-between gap-3">
                    <span class="text-[0.95rem] font-medium text-ink">{{ $level->label() }}</span>
                    @isset($counts[$level->value])
                        <span class="text-xs text-ink-faint tabular-nums">{{ trans_choice('{0} No one yet|{1} 1 person|[2,*] :count people', $counts[$level->value], ['count' => $counts[$level->value]]) }}</span>
                    @endisset
                </span>
                <span class="mt-0.5 block text-sm leading-snug text-ink-muted">{{ $level->hint() }}</span>
            </span>
            <x-coven::icon name="check" class="mt-1.5 size-4 text-calm-text opacity-0 transition-opacity group-has-[:checked]:opacity-100" />
        </label>
    @endforeach
    <p class="h-5 px-1 text-sm text-calm-text" role="status">
        @if ($saved)
            <span x-data x-init="setTimeout(() => $el.remove(), 2400)" class="inline-flex items-center gap-1.5"><x-coven::icon name="check" class="size-4" /> {{ __('Saved') }}</span>
        @endif
    </p>
</fieldset>

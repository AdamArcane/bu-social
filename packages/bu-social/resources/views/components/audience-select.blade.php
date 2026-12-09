@props(['field', 'label', 'levels'])
{{-- Who sees one profile detail. A native select: it stays a real control on every phone. --}}
<label class="inline-flex shrink-0 items-center gap-1.5 text-xs text-ink-muted">
    <x-bu::icon name="lock" class="size-3.5 text-ink-faint" />
    <span class="sr-only">{{ __('Who sees :field', ['field' => $label]) }}</span>
    <select wire:model="about.levels.{{ $field }}" aria-label="{{ __('Who sees :field', ['field' => $label]) }}"
            class="cursor-pointer rounded-full border border-line bg-surface py-1 pr-7 pl-3 text-xs text-ink-muted transition-colors hover:border-line-strong focus:border-calm-text focus:ring-2 focus:ring-calm/30 focus:outline-none">
        @foreach ($levels as $level)
            <option value="{{ $level->value }}">{{ $level->label() }}</option>
        @endforeach
    </select>
</label>

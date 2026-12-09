@props(['level'])
{{-- The small "who sees this" label the owner sees under a detail. --}}
<p {{ $attributes->class('mt-1 inline-flex items-center gap-1 text-xs text-ink-faint') }}>
    <x-bu::icon :name="$level->icon()" class="size-3" /> {{ __('Seen by :level', ['level' => $level->label()]) }}
</p>

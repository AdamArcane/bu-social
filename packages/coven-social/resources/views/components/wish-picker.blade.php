@props(['model' => 'wish', 'id' => 'wish'])
{{--
    "What would help?": how the writer would like people to respond. Optional; choosing the
    selected option again clears it. Bound to a Livewire property through $wire.
--}}
@php($wishes = \Coven\Social\Encouragement\ReplyWish::cases())
<div {{ $attributes }}>
    <p id="{{ $id }}-label" class="text-xs text-ink-muted">{{ __('What would help?') }} <span class="text-ink-faint">{{ __('Optional') }}</span></p>
    <div role="radiogroup" aria-labelledby="{{ $id }}-label" class="mt-1.5 flex flex-wrap gap-1.5">
        @foreach ($wishes as $option)
            <button type="button" role="radio"
                    x-bind:aria-checked="$wire.{{ $model }} === '{{ $option->value }}' ? 'true' : 'false'"
                    x-on:click="$wire.{{ $model }} = $wire.{{ $model }} === '{{ $option->value }}' ? null : '{{ $option->value }}'"
                    x-bind:class="$wire.{{ $model }} === '{{ $option->value }}' ? '{{ $option->tint() }} border-transparent shadow-soft' : 'border-line text-ink-muted hover:border-line-strong hover:text-ink'"
                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-[color,background-color,border-color,box-shadow] duration-200 active:scale-[0.97]">
                <x-coven::icon :name="$option->icon()" class="size-3.5" />
                {{ $option->label() }}
            </button>
        @endforeach
    </div>
    @foreach ($wishes as $option)
        <p x-cloak x-show="$wire.{{ $model }} === '{{ $option->value }}'" class="mt-1.5 text-xs text-ink-faint">{{ $option->hint() }}. {{ __('Readers see this above the replies.') }}</p>
    @endforeach
</div>

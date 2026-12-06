@props(['names'])
{{-- Shown only to the author: who is thinking of them. Names, never a number. --}}
<p {{ $attributes->class('flex items-start gap-2 rounded-2xl bg-calm-soft/50 px-3 py-2 text-sm leading-snug text-calm-text') }}>
    <x-coven::icon name="hand-heart" class="mt-px size-4 shrink-0" />
    <span>
        {{ trans_choice(':names is thinking of you.|:names are thinking of you.', count($names), ['names' => \Coven\Social\Encouragement\People::sentence($names)]) }}
        <span class="opacity-75">{{ __('Only you can see this.') }}</span>
    </span>
</p>

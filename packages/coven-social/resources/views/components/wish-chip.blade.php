@props(['wish'])
{{-- How the writer would like people to respond, shown on a card. --}}
@if ($wish)
    <span {{ $attributes->class('inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium '.$wish->tint()) }}>
        <x-coven::icon :name="$wish->icon()" class="size-3.5" />
        <span class="sr-only">{{ __('The writer would like:') }}</span>
        {{ $wish->label() }}
    </span>
@endif

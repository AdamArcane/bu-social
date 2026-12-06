@props(['live', 'count' => 0, 'label', 'variant' => 'pill'])
@php
    $count = (int) $count;
    // ":count" is left in place for the browser to fill in when the number changes.
    $withNew = __(':label, :count new', ['label' => $label]);
    $show = 'n > 0';
@endphp
{{-- A nav count the live-updates script keeps current. Without JavaScript it is simply the server's number. --}}
<span x-data="{ initial: {{ $count }}, get n() { return Number($store.covenCounts?.[@js($live)] ?? this.initial) } }" class="contents">
    @if ($variant === 'dot')
        <span x-show="{{ $show }}" @if ($count === 0) style="display: none" @endif
              x-transition:enter="transition-opacity duration-300 motion-reduce:transition-none" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
              x-transition:leave="transition-opacity duration-200 motion-reduce:transition-none" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
              class="absolute top-1.5 right-1.5 size-2.5 rounded-full bg-warm ring-2 ring-canvas" aria-hidden="true"></span>
        <span class="sr-only" x-text="n > 0 ? @js($withNew).replace(':count', n) : @js($label)">{{ $count > 0 ? str_replace(':count', (string) $count, $withNew) : $label }}</span>
    @else
        <span x-show="{{ $show }}" @if ($count === 0) style="display: none" @endif
              x-transition:enter="transition-opacity duration-300 motion-reduce:transition-none" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
              x-transition:leave="transition-opacity duration-200 motion-reduce:transition-none" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
              class="min-w-6 rounded-full bg-warm-soft px-2 py-0.5 text-center text-xs font-medium tabular-nums text-warm-text">
            <span x-text="n > 99 ? '99+' : n">{{ $count > 99 ? '99+' : $count }}</span><span class="sr-only"> {{ __('new') }}</span>
        </span>
    @endif
</span>

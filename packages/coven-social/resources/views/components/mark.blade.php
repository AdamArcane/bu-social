{{-- The brand mark (the BU Social lighthouse), read from config('coven.brand.mark'). Decorative. --}}
<img src="{{ asset(config('coven.brand.mark')) }}" alt="" width="32" height="32" {{ $attributes->merge(['class' => 'size-8 shrink-0 object-contain']) }} aria-hidden="true">

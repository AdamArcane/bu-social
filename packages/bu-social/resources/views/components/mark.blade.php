{{-- The brand mark (the BeU Social lighthouse), read from config('bu.brand.mark'). Decorative. --}}
<img src="{{ asset(config('bu.brand.mark')) }}" alt="" width="32" height="32" {{ $attributes->merge(['class' => 'size-8 shrink-0 object-contain']) }} aria-hidden="true">

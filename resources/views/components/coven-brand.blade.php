{{-- The Island mark and wordmark, the same as the bu shell's. --}}
<span {{ $attributes->class('bu-brand') }}>
    <x-bu::mark class="bu-brand-mark" />
    <span>{{ config('bu.brand.name') }}</span>
</span>

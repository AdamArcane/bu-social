{{-- The Island mark and wordmark, the same as the Coven shell's. --}}
<span {{ $attributes->class('coven-brand') }}>
    <x-coven::mark class="coven-brand-mark" />
    <span>{{ config('coven.brand.name', 'Coven Social') }}</span>
</span>

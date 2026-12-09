@php
    $brand = config('bu.brand.name');
@endphp
@component('bu::layouts.focus', ['title' => __('bu::digest.unsubscribed.title')])
    <article class="animate-settle">
        <h1 class="font-display text-[2.2rem] leading-[1.1] font-medium tracking-[-0.02em] text-ink sm:text-[2.75rem]">{{ __('bu::digest.unsubscribed.title') }}</h1>
        <p class="mt-4 max-w-xl text-[1.05rem] leading-relaxed text-ink-muted">{{ __('bu::digest.unsubscribed.body', ['brand' => $brand]) }}</p>
        <p class="mt-3 max-w-xl text-[1.05rem] leading-relaxed text-ink-muted">{{ __('bu::digest.unsubscribed.change_of_heart') }}</p>
        <a href="{{ route('bu.home') }}" class="cs-btn cs-btn--primary mt-8">{{ __('bu::digest.unsubscribed.cta', ['brand' => $brand]) }}</a>
    </article>
@endcomponent

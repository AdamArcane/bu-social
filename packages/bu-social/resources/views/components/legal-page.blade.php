@props(['title', 'intro'])
@php($brand = config('bu.brand.name'))
@component('bu::layouts.focus', ['title' => $title, 'description' => $intro])
    @slot('headerAction')
        @include('bu::partials.page-header-action')
    @endslot

    <article class="animate-settle">
        <header>
            <p class="text-sm font-medium text-calm-text">{{ $brand }}</p>
            <h1 class="mt-2 font-display text-[2.2rem] leading-[1.1] font-medium tracking-[-0.02em] text-ink sm:text-[2.75rem]">{{ $title }}</h1>
            <p class="mt-4 max-w-xl text-[1.05rem] leading-relaxed text-ink-muted">{{ $intro }}</p>
        </header>

        <div class="mt-10 space-y-9 text-[1rem] leading-relaxed text-ink [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-medium [&_h2]:text-ink [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-5 [&_a]:font-medium [&_a]:text-calm-text [&_a]:underline [&_a]:underline-offset-4">
            {{ $slot }}
        </div>

        <p class="mt-10 text-sm text-ink-faint">{{ __('Last updated :date.', ['date' => \Illuminate\Support\Carbon::parse(config('bu.legal.updated'))->isoFormat('LL')]) }}</p>
    </article>
@endcomponent

@props(['title', 'heading', 'intro', 'icon'])
{{-- A public page about the community: its heading, its content, and the way on to the other public pages. --}}
@component('bu::layouts.focus', ['title' => $title, 'description' => $intro])
    @slot('headerAction')
        @include('bu::partials.page-header-action')
    @endslot

    <article class="animate-settle">
        <header>
            <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-calm-soft text-calm-text">
                <x-bu::icon :name="$icon" class="size-6" />
            </span>
            <h1 class="mt-5 font-display text-[2.2rem] leading-[1.1] font-medium tracking-[-0.02em] text-balance text-ink sm:text-[2.75rem]">{{ $heading }}</h1>
            <p class="mt-4 max-w-xl text-[1.05rem] leading-relaxed text-ink-muted">{{ $intro }}</p>
        </header>

        {{ $slot }}
    </article>

    <x-bu::help-links class="mt-14 border-t border-line px-0 pt-6" />
@endcomponent

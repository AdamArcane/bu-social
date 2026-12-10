@php($email = config('bu.contact.email'))
@component('bu::layouts.focus', ['title' => __('Contact and support'), 'description' => __('Write to the people who run :brand, or find help if you need it now.', ['brand' => config('bu.brand.name')])])
    @slot('headerAction')
        @include('bu::partials.page-header-action')
    @endslot

    <article class="animate-settle">
        <header>
            <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-calm-soft text-calm-text">
                <x-bu::icon name="mail" class="size-6" />
            </span>
            <h1 class="mt-5 font-display text-[2.2rem] leading-[1.1] font-medium tracking-[-0.02em] text-ink sm:text-[2.75rem]">{{ __('Get in touch') }}</h1>
            <p class="mt-4 max-w-xl text-[1.05rem] leading-relaxed text-ink-muted">
                {{ __('Questions, feedback, or something you need us to know about? Send us an email.') }}
            </p>
        </header>

        <section class="mt-8 rounded-card border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="contact-email">
            <h2 id="contact-email" class="font-display text-xl font-medium text-ink">{{ __('Email') }}</h2>
            <a href="mailto:{{ $email }}" class="mt-2 inline-flex items-center gap-2 text-lg font-medium text-calm-text underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-calm">{{ $email }}</a>
        </section>

        <section class="mt-4 rounded-card border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="contact-response">
            <h2 id="contact-response" class="font-display text-xl font-medium text-ink">{{ __('When to expect a reply') }}</h2>
            <p class="mt-2 text-[0.98rem] leading-relaxed text-ink-muted">{{ __('We are a small team and we are not watching around the clock.') }} <x-bu::todo>how long a reply usually takes</x-bu::todo></p>
        </section>

        <p class="mt-6 text-[0.95rem] leading-relaxed text-ink-muted">
            {{ __('If you or someone else needs help right now, please use the') }}
            <a href="{{ route('bu.support') }}" class="font-medium text-calm-text underline underline-offset-4">{{ __('support page') }}</a>.
        </p>
    </article>

    <x-bu::help-links class="mt-14 border-t border-line px-0 pt-6" />
@endcomponent

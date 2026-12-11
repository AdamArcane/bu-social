@php
    $brand = (string) config('bu.brand.name');
    $email = (string) config('bu.contact.email');
@endphp
<x-bu::public-page icon="ear" :title="__('Accessibility')" :heading="__('Accessibility')"
                   :intro="__('We want :brand to work for everyone. This is what is in place today, what we know is missing, and how to tell us about a problem.', ['brand' => $brand])">
    <div class="mt-10 space-y-9 text-[1rem] leading-relaxed text-ink [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-medium [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-5">
        <section aria-labelledby="a11y-today">
            <h2 id="a11y-today">{{ __('What is in place') }}</h2>
            <ul>
                <li>{{ __('Light and dark themes.') }}</li>
                <li>{{ __('Animations and transitions are turned off when your device asks for reduced motion.') }}</li>
                <li>{{ __('You can zoom the page and enlarge text with your browser or device settings.') }}</li>
                <li>{{ __('A “Skip to content” link for keyboard and screen reader users, and a visible outline on focused controls.') }}</li>
                <li>{{ __('Group moderators can describe their group’s cover photo for screen readers.') }}</li>
            </ul>
        </section>

        <section aria-labelledby="a11y-gaps">
            <h2 id="a11y-gaps">{{ __('What we know is missing') }}</h2>
            <ul>
                <li>{{ __('You cannot yet write your own description for a photo in a post.') }}</li>
                <li>{{ __('Uploaded videos do not have captions.') }}</li>
            </ul>
        </section>

        <section aria-labelledby="a11y-standard">
            <h2 id="a11y-standard">{{ __('Standards') }}</h2>
            <p>{{ __('Accessibility matters to us, and we want :brand to be usable by everyone. We have not had a formal accessibility audit, and we do not claim to conform to any standard.', ['brand' => $brand]) }}</p>
        </section>

        <section aria-labelledby="a11y-tell">
            <h2 id="a11y-tell">{{ __('Tell us about a problem') }}</h2>
            <p>{{ __('If something is hard or impossible to use, write to') }} <a href="mailto:{{ $email }}" class="font-medium text-calm-text underline underline-offset-4">{{ $email }}</a>. {{ __('It helps to know the page, your device and browser, and any assistive technology you use.') }} {{ __('Replies usually come within a day or two.') }}</p>
            <p><a href="{{ route('bu.contact') }}" class="font-medium text-calm-text underline underline-offset-4">{{ __('Contact and support') }}</a></p>
        </section>
    </div>
</x-bu::public-page>

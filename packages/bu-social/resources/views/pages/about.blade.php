@php
    $brand = (string) config('bu.brand.name');
    $tagline = (string) config('bu.brand.tagline');
    $parentName = (string) config('bu.brand.parent.name');
    $parentUrl = (string) config('bu.brand.parent.url');
    $reasons = config('bu.profile.reasons');
@endphp
<x-bu::public-page icon="heart" :title="__('Our story')" :heading="$tagline"
                   :intro="__(':brand is a calmer kind of social space, built for belonging rather than attention. You don’t have to fit in to belong.', ['brand' => $brand])">
    <div class="mt-10 space-y-9 text-[1rem] leading-relaxed text-ink [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-medium [&_p]:mt-3">
        <section aria-labelledby="about-who">
            <h2 id="about-who">{{ __('Who it is for') }}</h2>
            <p>{{ __('People who want honest conversation, room for the hard days as well as the good ones, and others who show up for each other. You can join at your own pace and read for a while before you say anything.') }}</p>
            <p>{{ __('People come for different things, and a profile can say which:') }}</p>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach ($reasons as $reason)
                    <li class="rounded-full border border-line bg-surface px-3.5 py-1.5 text-sm shadow-soft">{{ __($reason) }}</li>
                @endforeach
            </ul>
            <p>{{ __(':brand is for people aged :age and over.', ['brand' => $brand, 'age' => config('bu.legal.minimum_age')]) }}</p>
        </section>

        <section aria-labelledby="about-why">
            <h2 id="about-why">{{ __('Why it exists') }}</h2>
            <p>{{ __('Much of social media asks you to compete for attention. Here your Home shows the people you follow and the groups you are in, newest first. Nobody gets ranked, nothing can be boosted, and there are no ads.') }}</p>
            <p>{{ __('We built :brand to be a different kind of social media, where you are not pressured to perform or to present yourself a certain way. Come as you are. Be you. Amber Lee is the brains behind all of it.', ['brand' => $brand]) }}</p>
            <p>{{ __('Sites like Facebook and Instagram put too much emphasis on friends lists, followers and influencers. This is meant to be a no pressure, no judgment zone, modeled loosely on the welcome found in group therapy sessions.') }}</p>
        </section>

        <section aria-labelledby="about-parent" class="rounded-card border border-line bg-surface p-5 shadow-soft sm:p-7">
            <h2 id="about-parent">{{ __('Part of :parent', ['parent' => $parentName]) }}</h2>
            <p>{{ __(':brand is the community of :parent.', ['brand' => $brand, 'parent' => $parentName]) }}</p>
            <p>{{ __(':parent is a podcast Amber Lee is creating to talk about mental health, the struggles people have, the stigmas around them and how to overcome them. She wants to bring in trauma survivors and others to tell their stories.', ['parent' => $parentName]) }}</p>
            <a href="{{ $parentUrl }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-calm-text underline-offset-4 hover:underline">
                {{ __('Visit :parent', ['parent' => $parentName]) }} <x-bu::icon name="arrow-right" class="size-4" />
            </a>
        </section>

        <div class="flex flex-col gap-2.5 sm:flex-row">
            @guest
                <a href="{{ route('register') }}" class="cs-btn cs-btn--primary min-h-12 px-6">{{ __('Join :brand', ['brand' => $brand]) }}</a>
            @endguest
            <a href="{{ route('bu.how-it-works') }}" class="cs-btn cs-btn--ghost min-h-12 px-6">{{ __('See how it works') }}</a>
        </div>
    </div>
</x-bu::public-page>

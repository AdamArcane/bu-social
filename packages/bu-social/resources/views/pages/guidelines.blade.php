@php
    $brand = config('bu.brand.name');
    $sections = [
        [
            'icon' => 'heart', 'tint' => 'bg-warm-soft text-warm-text',
            'title' => __('Be kind, especially when it is hard'),
            'points' => [
                __('Assume good intent. Most people here are carrying something you cannot see.'),
                __('Disagree with ideas, gently, and never with the person.'),
                __('Encourage rather than fix. Ask before giving advice; sometimes people only want to be heard.'),
            ],
        ],
        [
            'icon' => 'users', 'tint' => 'bg-calm-soft text-calm-text',
            'title' => __('Make room for everyone'),
            'points' => [
                __('No harassment, bullying, threats or pile-ons, in posts, replies or messages.'),
                __('No hateful content about who someone is: race, ethnicity, religion, gender, sexuality, disability, age, or anything like it.'),
                __('This is not a place to compete. No ranking people, shaming, or turning someone’s story into a debate.'),
            ],
        ],
        [
            'icon' => 'lock', 'tint' => 'bg-surface-sunken text-ink-muted',
            'title' => __('Protect each other’s stories'),
            'points' => [
                __('What people share in groups stays in groups. Do not screenshot or repost it elsewhere.'),
                __('Never share someone’s private information: addresses, phone numbers, photos, or anything they did not choose to share.'),
                __('Share your own experience. Talk about other people with the care you would want.'),
            ],
        ],
        [
            'icon' => 'sprout', 'tint' => 'bg-calm-soft text-calm-text',
            'title' => __('Talk about hard things safely'),
            'points' => [
                __('It is welcome to talk about struggles, grief, recovery and healing.'),
                __('Do not share graphic detail about self-harm or suicide methods, and never encourage anyone to hurt themselves.'),
                __('Peer support is not medical advice. Encourage people to find professional help, too.'),
            ],
        ],
        [
            'icon' => 'shield', 'tint' => 'bg-warm-soft text-warm-text',
            'title' => __('Keep it real'),
            'points' => [
                __('Be yourself. No impersonation, fake accounts, or pretending to be a professional you are not.'),
                __('No spam, scams, selling, or recruiting people into anything.'),
                __('No sexual content, and nothing illegal.'),
            ],
        ],
    ];
@endphp
@component('bu::layouts.focus', ['title' => __('Community guidelines'), 'description' => __('How we keep :brand kind and safe: what we ask of everyone, and what happens when something is not right.', ['brand' => $brand])])
    @slot('headerAction')
        @include('bu::partials.page-header-action')
    @endslot

    <article class="animate-settle">
        <header>
            <p class="text-sm font-medium text-calm-text">{{ $brand }}</p>
            <h1 class="mt-2 font-display text-[2.2rem] leading-[1.1] font-medium tracking-[-0.02em] text-ink sm:text-[2.75rem]">{{ __('Community guidelines') }}</h1>
            <p class="mt-4 max-w-xl text-[1.05rem] leading-relaxed text-ink-muted">
                {{ __(':brand is a quieter corner of the internet, built for belonging and real conversation. These guidelines are how we keep it that way. They apply everywhere here: posts, replies, groups and messages.', ['brand' => $brand]) }}
            </p>
        </header>

        <div class="mt-10 space-y-4">
            @foreach ($sections as $section)
                <section class="rounded-card border border-line bg-surface p-5 shadow-soft sm:p-7" aria-labelledby="guideline-{{ $loop->index }}">
                    <div class="flex items-center gap-3.5">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl {{ $section['tint'] }}">
                            <x-bu::icon :name="$section['icon']" class="size-5" />
                        </span>
                        <h2 id="guideline-{{ $loop->index }}" class="font-display text-xl leading-snug font-medium text-ink">{{ $section['title'] }}</h2>
                    </div>
                    <ul class="mt-4 space-y-2.5 sm:pl-[3.375rem]">
                        @foreach ($section['points'] as $point)
                            <li class="flex gap-3 text-[0.98rem] leading-relaxed text-ink">
                                <span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-bu-gold" aria-hidden="true"></span>
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <section class="mt-10" aria-labelledby="guidelines-enforcement">
            <h2 id="guidelines-enforcement" class="font-display text-2xl font-medium text-ink">{{ __('When something is not right') }}</h2>
            <div class="mt-4 space-y-4 text-[1rem] leading-relaxed text-ink">
                <p>{{ __('You never have to put up with something that makes this place feel unsafe. You can mute someone to stop seeing them, block them so you cannot see each other, or report a post, reply or profile. Nobody is told who reported them.') }}</p>
                <p>{{ __('Reports are read by the people who run :brand. Depending on what happened, we may remove content, send a gentle reminder, or suspend an account. Serious or repeated harm means leaving the community.', ['brand' => $brand]) }}</p>
                <p>{{ __('We are a small team and we are not watching around the clock, so please do not rely on a report in an emergency.') }}</p>
            </div>
        </section>

        <aside class="mt-10 flex items-start gap-4 rounded-card border border-warm/25 bg-warm-soft/50 p-5 sm:p-6">
            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-surface text-warm-text">
                <x-bu::icon name="life-buoy" class="size-5" />
            </span>
            <div>
                <h2 class="font-display text-lg font-medium text-ink">{{ __('If you or someone else needs help now') }}</h2>
                <p class="mt-1 text-[0.95rem] leading-relaxed text-ink">{{ __('Free, confidential support is available any time, day or night.') }}</p>
                <a href="{{ route('bu.support') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-warm-text underline-offset-4 hover:underline">
                    {{ __('Find support') }} <x-bu::icon name="arrow-right" class="size-4" />
                </a>
            </div>
        </aside>

        @if (strtotime((string) config('bu.guidelines.version')) !== false)
            <p class="mt-10 text-sm text-ink-faint">{{ __('Last updated :date.', ['date' => \Illuminate\Support\Carbon::parse(config('bu.guidelines.version'))->isoFormat('LL')]) }}</p>
        @endif
    </article>

    <x-bu::help-links class="mt-14 border-t border-line px-0 pt-6" />
@endcomponent

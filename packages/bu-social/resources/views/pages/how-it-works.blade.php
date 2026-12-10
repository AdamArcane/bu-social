@php
    use bu\Social\Donations\Donations;
    use bu\Social\Privacy\Circle;
    use bu\Social\Privacy\Level;

    $brand = (string) config('bu.brand.name');

    $questions = [
        __('Groups') => [
            [__('What are groups?'), __('Smaller rooms for particular conversations. Each has a welcome thread to say hello in, and members start discussions and reply. Only members can read what is said, and leaving is quiet: nobody is told.')],
            [__('How do I join one?'), __('Open the Groups page and choose Join. Private groups ask you to send a request, and a moderator lets you in.')],
            [__('Can I start a group?'), __('Not on your own yet. Groups are set up by the people who run :brand.', ['brand' => $brand])],
        ],
        __('Check-ins') => [
            [__('What is a check-in?'), __('An optional daily question on Home about how you are feeling, with room for a note. Only you can see it. Skipping a day is fine, there are no streaks, and you can turn it off. A gentle weekly reflection is offered at the weekend.')],
            [__('Can I ask for company?'), __('After some feelings, the check-in offers to post “:post” to the people you choose. Your feeling and your note stay private.', ['post' => config('bu.encouragement.company_post')])],
        ],
        __('Invites and messages') => [
            [__('Do I need an invite?'), __('No. Anyone can sign up. An invite link is a warm hello from someone you know, and a group link also brings you into that group.')],
            [__('What does the person who invited me learn?'), __('That you joined. They do not get anything else about you, and you choose whether to connect with them.')],
            [__('How do messages work?'), __('They are one-to-one, with no read receipts or typing dots. You decide who can write to you and who has to ask first.')],
        ],
        __('Cost and your account') => [
            [__('What does it cost?'), Donations::enabled()
                ? __('Nothing. :brand is free, with no ads. If you can spare a little, an optional donation helps keep it running.', ['brand' => $brand])
                : __('Nothing. :brand is free, with no ads.', ['brand' => $brand])],
            [__('How old do I need to be?'), __(':age or over.', ['age' => config('bu.legal.minimum_age')])],
            [__('Can I delete my account?'), __('Yes, from Account & security. The Privacy Policy explains what is removed.')],
        ],
    ];
@endphp
<x-bu::public-page icon="sprout" :title="__('How it works')" :heading="__('How it works')"
                   :intro="__('Who sees what you share, how groups and check-ins work, and answers to the common questions about :brand.', ['brand' => $brand])">
    <section class="mt-10" aria-labelledby="levels-title">
        <h2 id="levels-title" class="font-display text-2xl font-medium text-ink">{{ __('You choose who sees it') }}</h2>
        <p class="mt-3 leading-relaxed text-ink">{{ __('Every post, and your profile, has an audience. There are four levels, and each one includes everyone closer to you.') }}</p>

        {{-- Each step is a little wider than the one before it. --}}
        <ol class="mt-5 space-y-2.5">
            @foreach (Level::forSettings() as $level)
                <li @class(['flex items-center gap-4 rounded-card border border-line bg-surface p-4 shadow-soft', 'sm:mr-24' => $loop->iteration === 1, 'sm:mr-16' => $loop->iteration === 2, 'sm:mr-8' => $loop->iteration === 3])>
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-calm-soft text-calm-text">
                        <x-bu::icon :name="$level->icon()" class="size-5" />
                    </span>
                    <span>
                        <span class="block font-medium text-ink">{{ $level->label() }}</span>
                        <span class="block text-[0.95rem] leading-relaxed text-ink-muted">{{ $level->hint() }}</span>
                    </span>
                </li>
            @endforeach
        </ol>

        <p class="mt-4 text-[0.95rem] leading-relaxed text-ink-muted">{{ __('Your Circle is a private list of up to :limit people you pick yourself. Nobody is told they are on it. A post can also be kept to “Only me”, and someone you block sees none of it, whatever you choose.', ['limit' => Circle::limit()]) }}</p>
    </section>

    @foreach ($questions as $topic => $items)
        <section class="mt-10" aria-labelledby="faq-{{ $loop->index }}">
            <h2 id="faq-{{ $loop->index }}" class="font-display text-2xl font-medium text-ink">{{ $topic }}</h2>
            <div class="mt-4 divide-y divide-line overflow-hidden rounded-card border border-line bg-surface shadow-soft">
                @foreach ($items as [$question, $answer])
                    <details class="group">
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-medium text-ink transition-colors hover:bg-surface-sunken/60 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-calm [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <x-bu::icon name="chevron-down" class="size-4 text-ink-faint transition-transform duration-200 group-open:rotate-180" />
                        </summary>
                        <p class="px-5 pb-5 text-[0.95rem] leading-relaxed text-ink-muted">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endforeach

    <p class="mt-10 leading-relaxed text-ink">
        {{ __('Something else?') }}
        <a href="{{ route('bu.contact') }}" class="font-medium text-calm-text underline underline-offset-4">{{ __('Write to us') }}</a>.
    </p>
</x-bu::public-page>

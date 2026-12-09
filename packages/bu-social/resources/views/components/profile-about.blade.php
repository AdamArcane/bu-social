@props(['about', 'levels' => [], 'question', 'editUrl' => null])
{{--
    A member's "about" cards. `about` holds only what this viewer may see, so nothing here checks
    privacy. `levels` is given only to the owner, who sees a small audience label on each detail.
--}}
@php
    use bu\Social\Profile\AboutField;

    $audience = fn (AboutField $field) => $levels[$field->value] ?? null;
    $hasAbout = isset($about['pronouns']) || isset($about['reason']) || isset($about['location']);
@endphp
@if ($about === [] && $editUrl)
    <section class="rounded-card border border-dashed border-line bg-surface p-5">
        <h2 class="font-display text-lg font-medium text-ink">{{ __('About you') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ __('Share as much or as little as you like: pronouns, interests, where you are. You choose who sees each one.') }}</p>
        <a href="{{ $editUrl }}" class="mt-3 inline-flex items-center gap-2 rounded-full border border-line-strong px-3.5 py-1.5 text-sm font-medium text-ink transition-colors duration-200 hover:border-calm hover:bg-calm-soft/60">
            <x-bu::icon name="pen" class="size-4" /> {{ __('Add details') }}
        </a>
    </section>
@endif

@if ($hasAbout)
    <section aria-labelledby="about-you" class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 id="about-you" class="font-display text-lg font-medium text-ink">{{ __('About') }}</h2>
        <dl class="mt-3 space-y-3.5">
            @foreach ([[AboutField::Pronouns, 'user'], [AboutField::Location, 'map-pin'], [AboutField::Reason, 'sprout']] as [$field, $icon])
                @isset($about[$field->value])
                    <div class="flex items-start gap-3">
                        <x-bu::icon :name="$icon" class="mt-0.5 size-4 text-calm-text" />
                        <div class="min-w-0">
                            <dt class="text-xs text-ink-faint">{{ $field->label() }}</dt>
                            <dd class="text-[0.95rem] leading-snug break-words text-ink">{{ $about[$field->value] }}</dd>
                            @if ($audience($field))
                                <x-bu::about-audience :level="$audience($field)" />
                            @endif
                        </div>
                    </div>
                @endisset
            @endforeach
        </dl>
    </section>
@endif

@isset($about['seeking'])
    <section aria-labelledby="about-seeking" class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 id="about-seeking" class="font-display text-lg font-medium text-ink">{{ AboutField::Seeking->label() }}</h2>
        <p class="mt-2 inline-flex items-center gap-2 rounded-full bg-warm-soft px-3.5 py-1.5 text-sm text-warm-text">
            <x-bu::icon name="heart" class="size-4" /> {{ $about['seeking'] }}
        </p>
        @if ($audience(AboutField::Seeking))
            <x-bu::about-audience :level="$audience(AboutField::Seeking)" />
        @endif
    </section>
@endisset

@isset($about['interests'])
    <section aria-labelledby="about-interests-card" class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 id="about-interests-card" class="font-display text-lg font-medium text-ink">{{ AboutField::Interests->label() }}</h2>
        <ul class="mt-3 flex flex-wrap gap-2">
            @foreach ($about['interests'] as $interest)
                <li class="rounded-full bg-calm-soft px-3 py-1 text-sm text-calm-text">{{ $interest }}</li>
            @endforeach
        </ul>
        @if ($audience(AboutField::Interests))
            <x-bu::about-audience :level="$audience(AboutField::Interests)" class="mt-3" />
        @endif
    </section>
@endisset

@isset($about['sayHi'])
    <section aria-labelledby="about-say-hi" class="rounded-card border border-line bg-surface p-5 shadow-soft">
        <h2 id="about-say-hi" class="font-display text-lg font-medium text-ink">{{ AboutField::SayHi->label() }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ $question }}</p>
        <p class="mt-2 text-[0.95rem] leading-relaxed break-words whitespace-pre-line text-ink">{{ $about['sayHi'] }}</p>
        @if ($audience(AboutField::SayHi))
            <x-bu::about-audience :level="$audience(AboutField::SayHi)" class="mt-3" />
        @endif
    </section>
@endisset

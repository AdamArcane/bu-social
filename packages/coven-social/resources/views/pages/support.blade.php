@php
    $brand = config('coven.brand.name');
    $emergency = config('coven.support.emergency');
    $resources = (array) config('coven.support.resources', []);
@endphp
@component('coven::layouts.focus', ['title' => __('Support')])
    @slot('headerAction')
        @include('coven::partials.page-header-action')
    @endslot

    <article class="animate-settle">
        <header>
            <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-warm-soft text-warm-text">
                <x-coven::icon name="life-buoy" class="size-6" />
            </span>
            <h1 class="mt-5 font-display text-[2.2rem] leading-[1.1] font-medium tracking-[-0.02em] text-ink sm:text-[2.75rem]">{{ __('You do not have to go through this alone') }}</h1>
            <p class="mt-4 max-w-xl text-[1.05rem] leading-relaxed text-ink-muted">
                {{ __('If things feel like too much right now, please reach out to one of these free, confidential services. Real people are there to listen, any time of day or night.') }}
            </p>
        </header>

        @if (is_array($emergency))
            <section class="mt-8 flex flex-col gap-4 rounded-card bg-bu-plum p-5 text-on-ink shadow-lift sm:flex-row sm:items-center sm:p-6" aria-labelledby="support-emergency">
                <div class="min-w-0 flex-1">
                    <h2 id="support-emergency" class="font-display text-xl font-medium">{{ __($emergency['label']) }}</h2>
                    <p class="mt-1 text-[0.95rem] leading-relaxed text-on-ink/80">{{ __($emergency['detail']) }}</p>
                </div>
                @if (! empty($emergency['phone']))
                    <a href="tel:{{ $emergency['phone'] }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-bu-cream px-5 py-2.5 text-sm font-semibold text-bu-ink transition-transform hover:scale-[1.02] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-bu-cream">
                        <x-coven::icon name="phone" class="size-4" /> {{ __('Call :number', ['number' => $emergency['phone']]) }}
                    </a>
                @endif
            </section>
        @endif

        <div class="mt-4 space-y-3">
            @foreach ($resources as $resource)
                <section class="rounded-card border border-line bg-surface p-5 shadow-soft sm:p-6" aria-labelledby="support-{{ $loop->index }}">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <h2 id="support-{{ $loop->index }}" class="font-display text-xl font-medium text-ink">{{ $resource['name'] }}</h2>
                        @if (! empty($resource['region']))
                            <span class="text-xs font-medium tracking-[0.06em] text-ink-muted uppercase">{{ __($resource['region']) }}</span>
                        @endif
                    </div>
                    <p class="mt-2 text-[0.98rem] leading-relaxed text-ink-muted">{{ __($resource['detail']) }}</p>
                    @if (! empty($resource['actions']))
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($resource['actions'] as $action)
                                @php($external = str_starts_with($action['href'], 'http'))
                                <a href="{{ $action['href'] }}" @if ($external) target="_blank" rel="noopener" @endif
                                   @class(['cs-btn', 'cs-btn--primary' => $loop->first, 'cs-btn--ghost' => ! $loop->first])>
                                    <x-coven::icon :name="$action['icon'] ?? 'arrow-right'" class="size-4" />
                                    {{ __($action['label']) }}
                                    @if ($external)<span class="sr-only">{{ __('(opens in a new tab)') }}</span>@endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach
        </div>

        <section class="mt-12" aria-labelledby="support-worried">
            <h2 id="support-worried" class="font-display text-2xl font-medium text-ink">{{ __('If you are worried about someone here') }}</h2>
            <ul class="mt-4 space-y-3 text-[1rem] leading-relaxed text-ink">
                <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-calm" aria-hidden="true"></span><span>{{ __('Reach out to them directly, if you feel able to. A simple “I noticed, and I am here” can matter more than you know.') }}</span></li>
                <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-calm" aria-hidden="true"></span><span>{{ __('Share this page with them. Everything on it is free and confidential.') }}</span></li>
                <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-calm" aria-hidden="true"></span><span>{{ __('Let us know by reporting the post and choosing “I’m worried about this person”. We will look as soon as we can.') }}</span></li>
                <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-warm" aria-hidden="true"></span><span>{{ __('If you believe someone’s life is at risk right now, contact emergency services. Do not wait for us.') }}</span></li>
            </ul>
        </section>

        <p class="mt-12 border-t border-line pt-6 text-sm leading-relaxed text-ink-muted">
            {{ __(':brand is a peer community, not a crisis or medical service, and it is not monitored around the clock. The services above are independent of :brand.', ['brand' => $brand]) }}
            <a href="{{ route('coven.guidelines') }}" class="font-medium text-calm-text underline-offset-4 hover:underline">{{ __('Read our community guidelines') }}</a>.
        </p>
    </article>
@endcomponent

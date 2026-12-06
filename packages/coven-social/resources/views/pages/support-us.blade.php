@php
    $brand = config('coven.brand.name');
    $viaStripe = $host !== null && str_ends_with($host, 'stripe.com');
@endphp
@component('coven::layouts.focus', ['title' => __('Keep :brand running', ['brand' => $brand])])
    @slot('headerAction')
        @include('coven::partials.page-header-action')
    @endslot

    <article class="animate-settle">
        <header>
            <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-calm-soft text-calm-text">
                <x-coven::icon name="hand-heart" class="size-6" />
            </span>
            <h1 class="mt-5 font-display text-[2.2rem] leading-[1.1] font-medium tracking-[-0.02em] text-ink sm:text-[2.75rem]">{{ __('Keep :brand running', ['brand' => $brand]) }}</h1>
            <p class="mt-4 max-w-xl text-[1.05rem] leading-relaxed text-ink-muted">
                {{ __(':brand has no ads, never sells your data, and nothing here sits behind a paywall. It runs on small gifts from members who can spare a little.', ['brand' => $brand]) }}
            </p>
        </header>

        <section class="mt-8 rounded-card border border-line bg-surface p-5 shadow-soft sm:p-7" aria-labelledby="support-us-give">
            <h2 id="support-us-give" class="font-display text-xl font-medium text-ink sm:text-2xl">{{ __('Chip in, if you can') }}</h2>
            <p class="mt-2 text-[0.98rem] leading-relaxed text-ink-muted">{{ __('Give any amount, once. Or, if it suits you better, a little every month.') }}</p>

            <div class="mt-5 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="cs-btn cs-btn--primary justify-center">
                    <x-coven::icon name="heart" class="size-4" />
                    {{ __('Give once') }}
                    <span class="sr-only">{{ __('(opens in a new tab)') }}</span>
                </a>
                @if ($monthlyUrl)
                    <a href="{{ $monthlyUrl }}" target="_blank" rel="noopener noreferrer" class="cs-btn cs-btn--ghost justify-center">
                        <x-coven::icon name="sprout" class="size-4" />
                        {{ __($monthlyLabel) }}
                        <span class="sr-only">{{ __('(opens in a new tab)') }}</span>
                    </a>
                @endif
            </div>

            <p class="mt-4 flex items-start gap-2 text-sm leading-relaxed text-ink-muted">
                <x-coven::icon name="lock" class="mt-0.5 size-4 text-ink-faint" />
                <span>
                    @if ($viaStripe)
                        {{ __('Opens a secure Stripe page in a new tab. :brand never sees your card details.', ['brand' => $brand]) }}
                    @else
                        {{ __('Opens :host in a new tab.', ['host' => $host]) }}
                    @endif
                </span>
            </p>
        </section>

        @if ($monthlyCost || $costs !== [])
            <section class="mt-10" aria-labelledby="support-us-costs">
                <h2 id="support-us-costs" class="font-display text-2xl font-medium text-ink">{{ __('Where it goes') }}</h2>
                @if ($monthlyCost)
                    <p class="mt-2 text-[1rem] leading-relaxed text-ink-muted">{{ __('Running :brand costs :cost.', ['brand' => $brand, 'cost' => $monthlyCost]) }}</p>
                @else
                    <p class="mt-2 text-[1rem] leading-relaxed text-ink-muted">{{ __('Every gift goes to the everyday costs of keeping :brand online.', ['brand' => $brand]) }}</p>
                @endif
                @if ($costs !== [])
                    <ul class="mt-4 divide-y divide-line overflow-hidden rounded-card border border-line bg-surface">
                        @foreach ($costs as $cost)
                            <li class="flex items-baseline justify-between gap-4 px-5 py-3.5 text-[0.98rem]">
                                <span class="text-ink">{{ __($cost['label']) }}</span>
                                @if ($cost['amount'])
                                    <span class="shrink-0 text-sm tabular-nums text-ink-muted">{{ $cost['amount'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        <section class="mt-10" aria-labelledby="support-us-promise">
            <h2 id="support-us-promise" class="font-display text-2xl font-medium text-ink">{{ __('What giving does not change') }}</h2>
            <ul class="mt-4 space-y-3 text-[1rem] leading-relaxed text-ink">
                <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-calm" aria-hidden="true"></span><span>{{ __('Everything here is free for everyone, and it stays that way. Giving unlocks nothing.') }}</span></li>
                <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-calm" aria-hidden="true"></span><span>{{ __('There are no supporter badges or thank-you lists. Your profile never shows whether you gave.') }}</span></li>
                <li class="flex gap-3"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-warm" aria-hidden="true"></span><span>{{ __('If money is tight, please keep it. Being here, and being kind to each other, matters far more.') }}</span></li>
            </ul>
        </section>

        <p class="mt-12 border-t border-line pt-6 text-sm leading-relaxed text-ink-muted">
            {{ __('Gifts to :brand are voluntary and are not tax-deductible.', ['brand' => $brand]) }}
        </p>
    </article>
@endcomponent

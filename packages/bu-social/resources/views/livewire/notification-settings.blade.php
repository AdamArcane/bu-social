<div>
    <div class="px-4 pt-5 sm:px-0 lg:pt-8">
        <a href="{{ route('bu.settings.profile') }}" wire:navigate
           class="-ml-2 inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
            <x-bu::icon name="chevron-down" class="size-4 rotate-90" /> {{ __('Edit profile') }}
        </a>
        <h1 class="mt-3 font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Notifications') }}</h1>
        <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">{{ __('Choose what reaches you, and where. The app is always the quiet default. Email and your phone are only there if you ask for them. Anyone you mute or block never reaches you on any of them.') }}</p>
    </div>

    <div class="space-y-4 px-3 pt-5 pb-10 sm:px-0">
        {{-- This device: the browser asks for permission itself, then tells the server which device to use. --}}
        <section aria-labelledby="push-device" class="rounded-card border border-line/80 bg-surface p-5 sm:p-6">
            <div class="flex items-start gap-4">
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-calm-soft text-calm-text"><x-bu::icon name="bell" class="size-5" /></span>
                <div class="min-w-0 flex-1">
                    <h2 id="push-device" class="font-medium text-ink">{{ __('On this device') }}</h2>
                    @if ($pushReady)
                        <div x-data="buPush(@js($pushKey))" x-cloak>
                            <p class="mt-0.5 text-sm leading-relaxed text-ink-muted" role="status" aria-live="polite">
                                <span x-show="state === 'checking'">{{ __('One moment…') }}</span>
                                <span x-show="state === 'off'">{{ __('Get a gentle nudge on this phone or computer, even when BeU Social is closed. It only says that something is waiting, never what.') }}</span>
                                <span x-show="state === 'on'">{{ __('On. This device will get a nudge for the things you choose below.') }}</span>
                                <span x-show="state === 'denied'">{{ __('This browser is blocking notifications for BeU Social. You can allow them in its site settings, then come back.') }}</span>
                                <span x-show="state === 'unsupported'">{{ __('This browser cannot show notifications. On an iPhone, add BeU Social to your Home Screen first, then open it from there.') }}</span>
                            </p>
                            <div class="mt-3" x-show="state === 'off' || state === 'on'">
                                <button type="button" x-show="state === 'off'" x-on:click="enable()" class="cs-btn cs-btn--primary">{{ __('Turn on for this device') }}</button>
                                <button type="button" x-show="state === 'on'" x-on:click="disable()" class="cs-btn cs-btn--ghost">{{ __('Turn off for this device') }}</button>
                            </div>
                        </div>
                    @else
                        <p class="mt-0.5 text-sm leading-relaxed text-ink-muted">{{ __('Notifications on your phone are not set up on this server yet, so only the app and email are available for now.') }}</p>
                    @endif
                </div>
            </div>
        </section>

        @foreach ($kinds as $kind)
            <fieldset wire:key="kind-{{ $kind->value }}" class="rounded-card border border-line/80 bg-surface px-5 pt-4 pb-1 sm:px-6">
                <legend class="sr-only">{{ $kind->label() }}</legend>
                <div aria-hidden="true">
                    <p class="font-medium text-ink">{{ $kind->label() }}</p>
                    <p class="mt-0.5 text-sm leading-relaxed text-ink-muted">{{ $kind->hint() }}</p>
                </div>
                <div class="mt-2 divide-y divide-line/70">
                    @foreach ($kind->channels() as $channel)
                        @continue($channel === \bu\Social\Notifications\Channel::Push && ! $pushReady)
                        <x-bu::switch :id="'choice-'.$kind->value.'-'.$channel->value" :model="'choices.'.$kind->value.'.'.$channel->value" :label="$channel->label()" />
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>
</div>

<div>
    <div class="px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Settings') }}</h1>
        <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">{{ __('What reaches you, who can reach you, and how your account is kept safe.') }}</p>
    </div>

    <div class="space-y-4 px-3 pb-10 sm:px-0">
        <nav aria-label="{{ __('Settings') }}" class="overflow-hidden rounded-card border border-line/80 bg-surface">
            <ul class="divide-y divide-line/70">
                <li>
                    <a href="{{ route('bu.settings.notifications') }}" wire:navigate class="flex items-center gap-4 px-5 py-4 transition-colors hover:bg-surface-sunken/50 sm:px-7">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-warm-soft text-warm-text"><x-bu::icon name="bell" class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-ink">{{ __('Notifications') }}</span>
                            <span class="block text-sm text-ink-muted">{{ __('Choose whether notifications also reach you by email or on your phone') }}</span>
                        </span>
                        <x-bu::icon name="arrow-right" class="size-4 text-ink-faint" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('bu.messages.settings') }}" wire:navigate class="flex items-center gap-4 px-5 py-4 transition-colors hover:bg-surface-sunken/50 sm:px-7">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-surface-sunken text-ink-muted"><x-bu::icon name="message" class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-ink">{{ __('Messages') }}</span>
                            <span class="block text-sm text-ink-muted">{{ __('Who can start a conversation with you') }}</span>
                        </span>
                        <x-bu::icon name="arrow-right" class="size-4 text-ink-faint" />
                    </a>
                </li>

                @if (Route::has('bu.privacy'))
                    <li>
                        <a href="{{ route('bu.privacy') }}" wire:navigate class="flex items-center gap-4 px-5 py-4 transition-colors hover:bg-surface-sunken/50 sm:px-7">
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-calm-soft text-calm-text"><x-bu::icon name="circle-dot" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-ink">{{ __('Privacy and your Circle') }}</span>
                                <span class="block text-sm text-ink-muted">{{ __('Who can see your profile and posts, and who is in your Circle') }}</span>
                            </span>
                            <x-bu::icon name="arrow-right" class="size-4 text-ink-faint" />
                        </a>
                    </li>
                @endif
                <li>
                    <a href="{{ route('bu.safety.settings') }}" wire:navigate class="flex items-center gap-4 px-5 py-4 transition-colors hover:bg-surface-sunken/50 sm:px-7">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-surface-sunken text-ink-muted"><x-bu::icon name="ban" class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-ink">{{ __('Muted and blocked') }}</span>
                            <span class="block text-sm text-ink-muted">{{ __('People and groups you have stepped back from') }}</span>
                        </span>
                        <x-bu::icon name="arrow-right" class="size-4 text-ink-faint" />
                    </a>
                </li>

                @if ($accountUrl)
                    <li>
                        <a href="{{ $accountUrl }}" class="flex items-center gap-4 px-5 py-4 transition-colors hover:bg-surface-sunken/50 sm:px-7">
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-surface-sunken text-ink-muted"><x-bu::icon name="lock" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-ink">{{ __('Account & security') }}</span>
                                <span class="block text-sm text-ink-muted">{{ __('Email, password, two-factor and devices') }}</span>
                            </span>
                            <x-bu::icon name="arrow-right" class="size-4 text-ink-faint" />
                        </a>
                    </li>
                @endif

                @if (config('bu.live.enabled', true))
                    {{-- Shown once the live-updates script has read this member's setting. --}}
                    <li x-data="buLiveSwitch" x-show="$store.buLive?.available" style="display: none">
                        <button type="button" role="switch"
                                x-bind:aria-checked="$store.buLive?.enabled ? 'true' : 'false'" x-bind:aria-busy="$store.buLive?.busy ? 'true' : 'false'"
                                x-on:click="toggle()"
                                class="flex w-full items-center gap-4 px-5 py-4 text-left transition-colors hover:bg-surface-sunken/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-calm/40 sm:px-7">
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-surface-sunken text-ink-muted"><x-bu::icon name="live" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-ink">{{ __('Live updates') }}</span>
                                <span class="block text-sm text-ink-muted" x-text="$store.buLive?.enabled ? @js(__('New things appear while you are here')) : @js(__('Pages update when you open them'))"></span>
                            </span>
                            <span class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors duration-300 motion-reduce:transition-none"
                                  x-bind:class="$store.buLive?.enabled ? 'bg-calm' : 'bg-line-strong/70'" aria-hidden="true">
                                <span class="absolute top-0.5 left-0.5 size-5 rounded-full bg-surface shadow-soft transition-transform duration-300 ease-[var(--ease-calm)] motion-reduce:transition-none"
                                      x-bind:class="$store.buLive?.enabled && 'translate-x-5'"></span>
                            </span>
                        </button>
                    </li>
                @endif

                @if ($accountUrl && Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures())
                    <li>
                        <a href="{{ $accountUrl }}#delete-account" class="flex items-center gap-4 px-5 py-4 transition-colors hover:bg-surface-sunken/50 sm:px-7">
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-surface-sunken text-ink-muted"><x-bu::icon name="trash" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-ink">{{ __('Delete your account') }}</span>
                                <span class="block text-sm text-ink-muted">{{ __('Remove your profile, posts and photos for good') }}</span>
                            </span>
                            <x-bu::icon name="arrow-right" class="size-4 text-ink-faint" />
                        </a>
                    </li>
                @endif
            </ul>
        </nav>
    </div>
</div>

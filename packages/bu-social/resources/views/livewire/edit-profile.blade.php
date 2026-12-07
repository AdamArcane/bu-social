<div>
    <div class="flex items-end justify-between gap-4 px-4 pt-6 pb-4 sm:px-0 lg:pt-9">
        <div>
            <h1 class="font-display text-[1.75rem] leading-tight font-medium tracking-[-0.015em] text-ink">{{ __('Edit profile') }}</h1>
            <p class="mt-1 max-w-prose text-sm leading-relaxed text-ink-muted">{{ __('How you appear to everyone here. Changes show up straight away.') }}</p>
        </div>
        @if ($profileUrl)
            <a href="{{ $profileUrl }}" wire:navigate class="shrink-0 rounded-full px-3 py-2 text-sm font-medium text-calm-text transition-colors hover:bg-calm-soft/60">
                {{ __('View profile') }}
            </a>
        @endif
    </div>

    <div class="space-y-4 px-3 pb-10 sm:px-0">
        <form wire:submit="save" class="overflow-hidden rounded-card border border-line/80 bg-surface shadow-soft" novalidate>
            <div class="p-5 sm:p-7">
                {{-- Photo --}}
                <div class="flex items-center gap-4 sm:gap-5">
                    <div class="relative shrink-0">
                        @if ($photo && $photo->isPreviewable())
                            <img src="{{ $photo->temporaryUrl() }}" alt="{{ __('Your new photo') }}" class="size-20 rounded-full object-cover ring-1 ring-line sm:size-24">
                        @elseif ($currentAvatar)
                            <img src="{{ $currentAvatar }}" alt="{{ __('Your photo') }}" class="size-20 rounded-full object-cover ring-1 ring-line sm:size-24">
                        @else
                            <span class="inline-flex size-20 items-center justify-center rounded-full bg-calm-soft font-display text-2xl font-medium text-calm-text sm:size-24" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr(trim($name) !== '' ? $name : '?', 0, 1)) }}
                            </span>
                        @endif
                        <span wire:loading.flex wire:target="photo" class="absolute inset-0 items-center justify-center rounded-full bg-surface/80">
                            <x-bu::icon name="loader" class="size-5 animate-spin text-ink-muted" />
                        </span>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1">
                            <label for="profile-photo" class="cs-btn cs-btn--ghost cursor-pointer focus-within:ring-2 focus-within:ring-calm/40">
                                <x-bu::icon name="camera" class="size-4" />
                                {{ $hasPhoto ? __('Change photo') : __('Add a photo') }}
                                <input id="profile-photo" type="file" wire:model="photo" accept="image/*" class="sr-only">
                            </label>
                            @if ($hasPhoto)
                                <button type="button" wire:click="clearPhoto" class="rounded-full px-3 py-2 text-sm text-ink-muted transition-colors hover:bg-surface-sunken/70 hover:text-ink">
                                    {{ $photo ? __('Undo') : __('Remove') }}
                                </button>
                            @endif
                        </div>
                        <p class="mt-1.5 text-xs text-ink-faint">{{ __('A face, a pet, a favourite place. JPG or PNG, up to 4 MB.') }}</p>
                        @error('photo') <p class="cs-error mt-1" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-7 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="profile-name" class="cs-label">{{ __('Name') }}</label>
                        <input id="profile-name" type="text" wire:model="name" autocomplete="name" maxlength="80" required
                               @error('name') aria-invalid="true" aria-describedby="profile-name-error" @enderror class="cs-input">
                        @error('name') <p id="profile-name-error" class="cs-error mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="profile-handle" class="cs-label">{{ __('Handle') }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-faint" aria-hidden="true">@</span>
                            <input id="profile-handle" type="text" wire:model="handle" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="33" required
                                   aria-describedby="profile-handle-hint" @error('handle') aria-invalid="true" @enderror class="cs-input pl-8">
                        </div>
                        @error('handle')
                            <p id="profile-handle-hint" class="cs-error mt-1">{{ $message }}</p>
                        @else
                            <p id="profile-handle-hint" class="mt-1 text-xs text-ink-faint">{{ __('Your profile link. Changing it changes the link.') }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-5" x-data="{ left: {{ $bioLimit - mb_strlen($bio) }} }">
                    <div class="flex items-baseline justify-between gap-3">
                        <label for="profile-bio" class="cs-label">{{ __('A line about you') }} <span class="font-normal text-ink-faint">{{ __('(optional)') }}</span></label>
                        <span class="text-xs text-ink-faint tabular-nums" aria-hidden="true" x-text="left" x-bind:class="left < 20 && 'text-warm-text'">{{ $bioLimit - mb_strlen($bio) }}</span>
                    </div>
                    <textarea id="profile-bio" wire:model="bio" rows="3" maxlength="{{ $bioLimit }}" x-on:input="left = {{ $bioLimit }} - $el.value.length"
                              placeholder="{{ __('What brings you here, or what you love doing.') }}"
                              @error('bio') aria-invalid="true" @enderror
                              class="cs-input resize-none leading-relaxed"></textarea>
                    @error('bio') <p class="cs-error mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-line/70 bg-surface-sunken/40 px-5 py-3.5 sm:px-7">
                <p class="mr-auto text-sm" role="status" aria-live="polite">
                    <span wire:dirty wire:target="name,handle,bio" class="text-ink-muted">{{ __('Unsaved changes') }}</span>
                    @if ($saved)
                        <span wire:dirty.remove wire:target="name,handle,bio" class="inline-flex items-center gap-1.5 text-calm-text">
                            <x-bu::icon name="check" class="size-4" /> {{ __('Saved') }}
                        </span>
                    @endif
                </p>
                <button type="submit" class="cs-btn cs-btn--primary" wire:loading.attr="disabled" wire:target="save,photo">
                    <x-bu::icon name="loader" class="size-4 animate-spin" wire:loading wire:target="save" />
                    {{ __('Save changes') }}
                </button>
            </div>
        </form>

        {{-- The rest of "you" lives elsewhere; say where rather than leave people hunting. --}}
        <nav aria-label="{{ __('More settings') }}" class="overflow-hidden rounded-card border border-line/80 bg-surface">
            <ul class="divide-y divide-line/70">
                @if ($privacyUrl)
                    <li>
                        <a href="{{ $privacyUrl }}" wire:navigate class="flex items-center gap-4 px-5 py-4 transition-colors hover:bg-surface-sunken/50 sm:px-7">
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-calm-soft text-calm-text"><x-bu::icon name="circle-dot" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-ink">{{ __('Who can see your profile') }}</span>
                                <span class="block text-sm text-ink-muted">{{ __('Privacy levels and your Circle') }}</span>
                            </span>
                            <x-bu::icon name="arrow-right" class="size-4 text-ink-faint" />
                        </a>
                    </li>
                @endif
                <li>
                    <a href="{{ $notificationsUrl }}" wire:navigate class="flex items-center gap-4 px-5 py-4 transition-colors hover:bg-surface-sunken/50 sm:px-7">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-warm-soft text-warm-text"><x-bu::icon name="bell" class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium text-ink">{{ __('Notifications') }}</span>
                            <span class="block text-sm text-ink-muted">{{ __('Choose what reaches you, in the app, by email or on your phone') }}</span>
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
                <li class="px-5 py-4 sm:px-7">
                    <x-bu::theme-switch />
                </li>
            </ul>
        </nav>
    </div>
</div>

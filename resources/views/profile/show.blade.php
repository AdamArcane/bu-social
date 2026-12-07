<x-app-layout :title="__('Account & security')">
    <x-slot name="header">
        <h1 class="font-display text-3xl font-medium tracking-tight text-ink">
            {{ __('Account & security') }}
        </h1>
        <p class="mt-1.5 text-sm text-ink-muted">{{ __('Your sign-in details, password and devices. Only you can see this page.') }}</p>
    </x-slot>

    <div>
        <div class="pb-10">
            @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                @livewire('profile.update-profile-information-form')

                <x-section-border />
            @endif

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()) && ! is_null($user->getAuthPassword()))
                <div class="">
                    @livewire('profile.update-password-form')
                </div>

                <x-section-border />
            @else
                <div class="">
                    @livewire('profile.set-password-form')
                </div>

                <x-section-border />
            @endif

            @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication() && ! is_null($user->getAuthPassword()))
                <div class="">
                    @livewire('profile.two-factor-authentication-form')
                </div>

                <x-section-border />
            @endif

            @if (JoelButcher\Socialstream\Socialstream::show())
                <div class="">
                    @livewire('profile.connected-accounts-form')
                </div>
            @endif


            @if ( ! is_null($user->getAuthPassword()))
                <x-section-border />

                <div class="">
                    @livewire('profile.logout-other-browser-sessions-form')
                </div>
            @endif

            @if (Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures() && ! is_null($user->getAuthPassword()))
                <x-section-border />

                <div id="delete-account" class="scroll-mt-24">
                    @livewire('profile.delete-user-form')
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

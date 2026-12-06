<x-guest-layout :title="__('Confirm your password')">
    <x-authentication-card :heading="__('Confirm it is you')" :lede="__('This part of your account is protected. Please enter your password to continue.')">
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <x-validation-errors />

        <form method="POST" action="{{ route('password.confirm') }}" class="cs-form">
            @csrf

            <div class="cs-field">
                <x-label for="password" value="{{ __('Password') }}" />
                <x-password-input id="password" name="password" required autocomplete="current-password" autofocus />
            </div>

            <div class="cs-actions">
                <x-button class="cs-btn--block">{{ __('Continue') }}</x-button>
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>

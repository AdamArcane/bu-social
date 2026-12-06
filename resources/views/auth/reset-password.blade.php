<x-guest-layout :title="__('Reset your password')">
    <x-authentication-card :heading="__('Choose a new password')" :lede="__('Pick something you have not used here before.')">
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <x-validation-errors />

        <form method="POST" action="{{ route('password.update') }}" class="cs-form">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div class="cs-field">
                <x-label for="email" value="{{ __('Email') }}" />
                <x-input id="email" type="email" name="email" :value="old('email', $request->email)" required autocomplete="username" inputmode="email"
                         :aria-invalid="$errors->has('email') ? 'true' : null" />
            </div>

            <div class="cs-field">
                <x-label for="password" value="{{ __('New password') }}" />
                <x-password-input id="password" name="password" required autofocus autocomplete="new-password" aria-describedby="password-hint"
                                  :aria-invalid="$errors->has('password') ? 'true' : null" />
                <p id="password-hint" class="cs-hint">{{ __('At least 8 characters.') }}</p>
            </div>

            <div class="cs-field">
                <x-label for="password_confirmation" value="{{ __('Confirm new password') }}" />
                <x-password-input id="password_confirmation" name="password_confirmation" required autocomplete="new-password" />
            </div>

            <div class="cs-actions">
                <x-button class="cs-btn--block">{{ __('Save new password') }}</x-button>
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>

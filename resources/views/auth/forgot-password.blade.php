<x-guest-layout :title="__('Forgot your password?')">
    <x-authentication-card :heading="__('Forgot your password?')" :lede="__('It happens. Enter your email and we will send you a link to choose a new one.')">
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        @session('status')
            <div class="cs-status" role="status">{{ $value }}</div>
        @endsession

        <x-validation-errors />

        <form method="POST" action="{{ route('password.email') }}" class="cs-form">
            @csrf

            <div class="cs-field">
                <x-label for="email" value="{{ __('Email') }}" />
                <x-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" inputmode="email"
                         :aria-invalid="$errors->has('email') ? 'true' : null" />
            </div>

            <div class="cs-actions">
                <x-button class="cs-btn--block">{{ __('Send reset link') }}</x-button>
            </div>
        </form>

        <p class="cs-auth-switch">{{ __('Remembered it?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
    </x-authentication-card>
</x-guest-layout>

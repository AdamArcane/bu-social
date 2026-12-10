@php($brand = config('bu.brand.name', 'BeU Social'))
<x-guest-layout :title="__('Log in')" :description="__('Sign in to :brand to catch up with your people, your groups and your messages.', ['brand' => config('bu.brand.name')])">
    <x-authentication-card :heading="__('Welcome')" :accent="__('back.')" :lede="__('Log in to pick up where you left off.')">
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <x-validation-errors />

        @session('status')
            <div class="cs-status" role="status">{{ $value }}</div>
        @endsession

        <form method="POST" action="{{ route('login') }}" class="cs-form">
            @csrf

            <div class="cs-field">
                <x-label for="email" value="{{ __('Email') }}" />
                <x-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" inputmode="email"
                         :aria-invalid="$errors->has('email') ? 'true' : null" />
            </div>

            <div class="cs-field">
                <div class="cs-field-head">
                    <x-label for="password" value="{{ __('Password') }}" />
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}">{{ __('Forgot it?') }}</a>
                    @endif
                </div>
                <x-password-input id="password" name="password" required autocomplete="current-password" />
            </div>

            <label for="remember_me" class="cs-choice">
                <x-checkbox id="remember_me" name="remember" />
                <span>{{ __('Keep me logged in on this device') }}</span>
            </label>

            <div class="cs-actions">
                <x-button class="cs-btn--block">{{ __('Log in') }}</x-button>
            </div>
        </form>

        @if (JoelButcher\Socialstream\Socialstream::show())
            <x-socialstream />
        @endif

        @if (Route::has('register'))
            <p class="cs-auth-switch">{{ __('New to :brand?', ['brand' => $brand]) }} <a href="{{ route('register') }}">{{ __('Create an account') }}</a></p>
        @endif
    </x-authentication-card>
</x-guest-layout>

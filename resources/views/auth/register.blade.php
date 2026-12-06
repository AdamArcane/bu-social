@php($brand = config('coven.brand.name', 'Coven Social'))
<x-guest-layout :title="__('Create your account')">
    <x-authentication-card :heading="__('Come')" :accent="__('on in.')" :lede="__('Create your account. It takes about a minute.')">
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <x-validation-errors />

        <form method="POST" action="{{ route('register') }}" class="cs-form">
            @csrf

            <div class="cs-field">
                <x-label for="name" value="{{ __('Display name') }}" />
                <x-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="nickname" aria-describedby="display-name-hint"
                         :aria-invalid="$errors->has('name') ? 'true' : null" />
                <p id="display-name-hint" class="cs-hint">{{ __('Your name or a nickname. You can change it later.') }}</p>
            </div>

            <div class="cs-field">
                <x-label for="email" value="{{ __('Email') }}" />
                <x-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" inputmode="email"
                         :aria-invalid="$errors->has('email') ? 'true' : null" />
            </div>

            <div class="cs-field">
                <x-label for="password" value="{{ __('Password') }}" />
                <x-password-input id="password" name="password" required autocomplete="new-password" aria-describedby="password-hint"
                                  :aria-invalid="$errors->has('password') ? 'true' : null" />
                <p id="password-hint" class="cs-hint">{{ __('At least 8 characters.') }}</p>
            </div>

            <div class="cs-field">
                <x-label for="password_confirmation" value="{{ __('Confirm password') }}" />
                <x-password-input id="password_confirmation" name="password_confirmation" required autocomplete="new-password" />
            </div>

            @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                <label for="terms" class="cs-choice">
                    <x-checkbox name="terms" id="terms" required />
                    <span>
                        {!! __('I agree to the :terms_of_service and :privacy_policy', [
                            'terms_of_service' => '<a target="_blank" href="'.route('terms.show').'" class="cs-link">'.__('Terms of Service').'</a>',
                            'privacy_policy' => '<a target="_blank" href="'.route('policy.show').'" class="cs-link">'.__('Privacy Policy').'</a>',
                        ]) !!}
                    </span>
                </label>
            @endif

            <div class="cs-actions">
                <x-button class="cs-btn--block">{{ __('Create account') }}</x-button>
            </div>
        </form>

        @if (JoelButcher\Socialstream\Socialstream::show())
            <x-socialstream />
        @endif

        <p class="cs-auth-switch">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
    </x-authentication-card>
</x-guest-layout>

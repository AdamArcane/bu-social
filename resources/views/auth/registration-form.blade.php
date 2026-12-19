<form method="POST" action="{{ route('register') }}" class="cs-form">
    @csrf

    <div class="cs-field">
        <x-label for="name" value="{{ __('Display name') }}" />
        <x-input id="name" type="text" name="name" :value="old('name')" required :autofocus="$autofocus ?? false" autocomplete="nickname" aria-describedby="display-name-hint"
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

    <p class="cs-hint">{!! __('By creating an account you agree to the :terms and :privacy.', [
        'terms' => '<a target="_blank" href="'.route('bu.terms').'" class="cs-link">'.__('Terms of Service').'</a>',
        'privacy' => '<a target="_blank" href="'.route('bu.privacy-policy').'" class="cs-link">'.__('Privacy Policy').'</a>',
    ]) !!}</p>
</form>

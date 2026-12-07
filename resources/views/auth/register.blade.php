@php($brand = config('bu.brand.name', 'BeU Social'))
<x-guest-layout :title="__('Create your account')">
    <x-authentication-card :heading="__('Come')" :accent="__('on in.')" :lede="__('Create your account. It takes about a minute.')">
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <x-validation-errors />

        @if (class_exists(\bu\Social\Invites\Invites::class) && ($heldInvite = app(\bu\Social\Invites\Invites::class)->held(session()->driver())))
            @php($inviterName = \bu\Social\Encouragement\People::name($heldInvite->profile))
            <p class="cs-invite-banner">
                <span class="cs-invite-avatar">
                    @if ($inviterAvatar = \bu\Social\Support\Avatar::url($heldInvite->profile, $heldInvite->profile->user))
                        <img src="{{ $inviterAvatar }}" alt="" width="36" height="36" decoding="async">
                    @else
                        <span aria-hidden="true">{{ mb_strtoupper(mb_substr(ltrim($inviterName, '@'), 0, 1)) }}</span>
                    @endif
                </span>
                <span>{{ $heldInvite->community ? __(':name invited you to :group.', ['name' => $inviterName, 'group' => $heldInvite->community->getAttribute('name')]) : __(':name invited you. Welcome.', ['name' => $inviterName]) }}</span>
            </p>
        @endif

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

            <p class="cs-hint">{!! __('By creating an account you agree to the :terms and :privacy.', [
                'terms' => '<a target="_blank" href="'.route('bu.terms').'" class="cs-link">'.__('Terms of Service').'</a>',
                'privacy' => '<a target="_blank" href="'.route('bu.privacy-policy').'" class="cs-link">'.__('Privacy Policy').'</a>',
            ]) !!}</p>
        </form>

        @if (JoelButcher\Socialstream\Socialstream::show())
            <x-socialstream />
        @endif

        <p class="cs-auth-switch">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
    </x-authentication-card>
</x-guest-layout>

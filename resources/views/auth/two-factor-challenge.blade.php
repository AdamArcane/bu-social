{{-- No Alpine on guest pages, so the recovery-code path is a native disclosure. Fortify accepts either field. --}}
<x-guest-layout :title="__('Two-factor authentication')">
    <x-authentication-card :heading="__('One more step')" :lede="__('Enter the 6-digit code from your authenticator app.')">
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <x-validation-errors />

        <form method="POST" action="{{ route('two-factor.login') }}" class="cs-form">
            @csrf

            <div class="cs-field">
                <x-label for="code" value="{{ __('Authentication code') }}" />
                <x-input id="code" type="text" inputmode="numeric" pattern="[0-9 ]*" name="code" autofocus autocomplete="one-time-code" />
            </div>

            <details class="cs-disclosure" @if ($errors->has('recovery_code') || old('recovery_code')) open @endif>
                <summary>{{ __('Lost your device? Use a recovery code') }}</summary>
                <div class="cs-field">
                    <x-label for="recovery_code" value="{{ __('Recovery code') }}" />
                    <x-input id="recovery_code" type="text" name="recovery_code" autocomplete="one-time-code" autocapitalize="none" spellcheck="false" />
                </div>
            </details>

            <div class="cs-actions">
                <x-button class="cs-btn--block">{{ __('Log in') }}</x-button>
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>

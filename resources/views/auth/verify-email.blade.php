<x-guest-layout :title="__('Verify your email')">
    <x-authentication-card :heading="__('Check your inbox')" :lede="__('We sent you a link to confirm your email address. Open it to finish setting up your account.')">
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        @if (session('status') == 'verification-link-sent')
            <div class="cs-status" role="status">
                {{ __('A new link is on its way to the email address on your account.') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="cs-actions">
            @csrf
            <x-button class="cs-btn--block">{{ __('Send the link again') }}</x-button>
        </form>

        <div class="cs-actions--split">
            <a href="{{ route('profile.show') }}" class="cs-link">{{ __('Change email address') }}</a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="cs-btn cs-btn--quiet">{{ __('Log out') }}</button>
            </form>
        </div>
    </x-authentication-card>
</x-guest-layout>

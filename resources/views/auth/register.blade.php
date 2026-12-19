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

        @include('auth.registration-form', ['autofocus' => true])

        @if (JoelButcher\Socialstream\Socialstream::show())
            <x-socialstream />
        @endif

        <p class="cs-auth-switch">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
    </x-authentication-card>
</x-guest-layout>

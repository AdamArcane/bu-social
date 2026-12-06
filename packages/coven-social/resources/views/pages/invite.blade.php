{{--
    Where an invite link lands. Phone first, in the sign-in pages' look, light or dark.
    It shows who sent the link and, for a group link, the group. Nothing about the inviter
    beyond their name and photo, which they chose to share by sending it.
--}}
@php
    $brand = (string) config('coven.brand.name');
    $tagline = (string) config('coven.brand.tagline');
    $place = $tagline !== '' ? $brand.', '.\Illuminate\Support\Str::lcfirst(rtrim($tagline, '.')) : $brand;
@endphp
<x-guest-layout :title="$invite ? __(':name invited you', ['name' => $invite['name']]) : __('Invite link')">
    @push('head')
        <meta name="robots" content="noindex">
    @endpush

    @if ($invite)
        <x-authentication-card :heading="__('You’re')" :accent="__('invited.')" :lede="config('coven.brand.description')">
            <x-slot name="logo">
                <x-authentication-card-logo />
            </x-slot>

            <figure class="cs-invite">
                <span class="cs-invite-avatar">
                    @if ($invite['avatar'])
                        <img src="{{ $invite['avatar'] }}" alt="" width="56" height="56" decoding="async">
                    @else
                        <span aria-hidden="true">{{ mb_strtoupper(mb_substr(ltrim($invite['name'], '@'), 0, 1)) }}</span>
                    @endif
                </span>
                <blockquote class="cs-invite-note">
                    @if ($invite['group'])
                        {{ __(':name invited you to join them in :group on :place.', ['name' => $invite['name'], 'group' => $invite['group']['name'], 'place' => $place]) }}
                    @else
                        {{ __(':name invited you to :place.', ['name' => $invite['name'], 'place' => $place]) }}
                    @endif
                </blockquote>
            </figure>

            @if ($invite['group'])
                <div class="cs-invite-group cs-invite-group--{{ $invite['group']['style']['tone'] }}">
                    <span class="cs-invite-group-icon">
                        @if ($invite['group']['style']['image'])
                            <img src="{{ $invite['group']['style']['image'] }}" alt="">
                        @else
                            <x-coven::icon :name="$invite['group']['style']['icon']" />
                        @endif
                    </span>
                    <span>
                        <span class="cs-invite-group-label">{{ __('You’ll join this group') }}</span>
                        <span class="cs-invite-group-name">{{ $invite['group']['name'] }}</span>
                        @if ($invite['group']['description'] !== '')
                            <span class="cs-invite-group-about">{{ $invite['group']['description'] }}</span>
                        @endif
                    </span>
                </div>
            @endif

            <div class="cs-actions">
                <a href="{{ route('register') }}" class="cs-btn cs-btn--primary cs-btn--block">{{ __('Create your account') }}</a>
                <a href="{{ route('login') }}" class="cs-btn cs-btn--ghost cs-btn--block">{{ __('I already have an account') }}</a>
            </div>

            <p class="cs-hint cs-invite-privacy">
                {{ __('If you join, :name gets a quiet note that you’re here. Nothing else is shared, and whether you connect is up to you.', ['name' => $invite['firstName']]) }}
            </p>
        </x-authentication-card>
    @else
        <x-authentication-card :heading="__('This link')" :accent="__('has been retired.')" :lede="__('Whoever shared it has made a new one since. You are still very welcome here.')">
            <x-slot name="logo">
                <x-authentication-card-logo />
            </x-slot>

            <div class="cs-actions">
                <a href="{{ route('register') }}" class="cs-btn cs-btn--primary cs-btn--block">{{ __('Create your account') }}</a>
                <a href="{{ route('login') }}" class="cs-btn cs-btn--ghost cs-btn--block">{{ __('Log in') }}</a>
            </div>
        </x-authentication-card>
    @endif
</x-guest-layout>

{{-- Only providers with credentials are offered: a button that cannot work is worse than none. --}}
@php
    $providers = collect(\JoelButcher\Socialstream\Socialstream::providers())
        ->filter(fn (array $provider): bool => filled(config("services.{$provider['id']}.client_id"))
            && filled(config("services.{$provider['id']}.client_secret")))
        ->values();
@endphp

@if ($providers->isNotEmpty() || $errors->has('socialstream'))
    <div class="cs-social">
        @if ($providers->isNotEmpty())
            <p class="cs-social-divider">{{ __('or') }}</p>
        @endif

        <x-input-error :for="'socialstream'" />

        <div class="cs-social-list">
            @foreach ($providers as $provider)
                <a class="cs-btn cs-btn--ghost" href="{{ route('oauth.redirect', $provider['id']) }}">
                    <x-socialstream-icons.provider-icon :provider="$provider['id']" />
                    {{ __('Continue with :provider', ['provider' => $provider['name'] ?? $provider['buttonLabel']]) }}
                </a>
            @endforeach
        </div>
    </div>
@endif

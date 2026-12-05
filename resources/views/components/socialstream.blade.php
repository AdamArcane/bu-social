@php($providers = \JoelButcher\Socialstream\Socialstream::providers())

@if (! empty($providers) || $errors->has('socialstream'))
    <div class="cs-social">
        @if (! empty($providers))
            <p class="cs-social-divider">{{ config('socialstream.prompt', 'Or continue with') }}</p>
        @endif

        <x-input-error :for="'socialstream'" class="text-center" />

        @foreach ($providers as $provider)
            <a class="coven-button coven-button-secondary" href="{{ route('oauth.redirect', $provider['id']) }}">
                <x-socialstream-icons.provider-icon :provider="$provider['id']" class="h-5 w-5" />
                {{ $provider['buttonLabel'] }}
            </a>
        @endforeach
    </div>
@endif

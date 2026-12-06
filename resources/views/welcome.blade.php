<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ collect([config('coven.brand.name'), config('coven.brand.tagline')])->filter()->implode(' · ') }}</title>
    @include('coven::partials.meta')
    <link rel="icon" type="image/png" href="{{ asset(config('coven.brand.mark')) }}">
    <link rel="apple-touch-icon" href="{{ asset(config('coven.brand.touch_icon')) }}">
    @fonts
    <link rel="stylesheet" href="{{ asset('css/coven-foundation.css') }}?v={{ filemtime(public_path('css/coven-foundation.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/coven-public.css') }}?v={{ filemtime(public_path('css/coven-public.css')) }}">
</head>
<body class="coven-public">
    <header class="coven-public-header">
        <div class="coven-wrap coven-public-bar">
            <a href="{{ url('/') }}" aria-label="{{ __(':brand home', ['brand' => config('coven.brand.name')]) }}"><x-coven-brand /></a>
            <nav aria-label="Primary" class="coven-public-nav">
                @auth
                    <a class="coven-button coven-button-primary" href="{{ route('dashboard') }}">{{ __('Open :brand', ['brand' => config('coven.brand.name')]) }}</a>
                @else
                    @if (Route::has('login'))
                        <a class="coven-button coven-button-secondary" href="{{ route('login') }}">Log in</a>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    <main>
        <section class="coven-wrap coven-landing-hero" aria-labelledby="landing-title">
            <div class="coven-landing-copy">
                @if (filled(config('coven.brand.tagline')))
                    <p class="coven-landing-tagline">{{ config('coven.brand.tagline') }}</p>
                @endif
                <h1 id="landing-title">You don’t have to fit in to <em>belong.</em></h1>
                <p>Real conversations, everyday interests, and figuring things out together. Come as you are and join in at your own pace.</p>
                <div class="coven-landing-actions">
                    @auth
                        <a class="coven-button coven-button-primary" href="{{ route('dashboard') }}">Go to the community</a>
                    @else
                        @if (Route::has('register'))
                            <a class="coven-button coven-button-primary" href="{{ route('register') }}">Create an account <span aria-hidden="true">→</span></a>
                        @endif
                    @endauth
                    <a class="coven-button coven-button-secondary" href="#community">Explore the community</a>
                </div>
            </div>

            <div class="coven-landing-image" aria-hidden="true">
                <x-coven-island-scene />
            </div>
        </section>

        <section class="coven-topics" id="community" aria-labelledby="topics-title">
            <div class="coven-wrap">
                <h2 id="topics-title">What brings you here?</h2>
                <ul class="coven-topic-list">
                    @foreach (['the-front-porch' => 'chat-bubble-left-right', 'work-in-progress' => 'pencil-square', 'small-wins' => 'sun'] as $slug => $icon)
                        <li>
                            <x-filament::icon :icon="'heroicon-o-' . $icon" aria-hidden="true" />
                            <h3>{{ config("starter-groups.{$slug}.name") }}</h3>
                            <p>{{ config("starter-groups.{$slug}.description") }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' · Coven Social' : 'Coven Social' }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/coven-mark.svg') }}">
    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <link rel="stylesheet" href="{{ asset('css/coven-foundation.css') }}?v={{ filemtime(public_path('css/coven-foundation.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/coven-public.css') }}?v={{ filemtime(public_path('css/coven-public.css')) }}">
</head>
<body class="coven-public coven-auth">
    <main class="cs-auth">
        <div class="cs-auth-content">
            {{ $slot }}
        </div>
        <div class="cs-art" aria-hidden="true">
            <img src="{{ asset('images/moonlit-clearing.webp') }}" width="1122" height="1402" alt="" loading="lazy">
        </div>
    </main>
    @stack('modals')
</body>
</html>

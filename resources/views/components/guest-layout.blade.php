@php($brand = config('coven.brand.name', 'Coven Social'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    {{-- The sign-in pages are always the dark side of the brand, whatever the device's setting. --}}
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#141216">
    <title>{{ isset($title) ? $title.' · '.$brand : $brand }}</title>

    @if (config('coven.brand.mark'))
        <link rel="icon" type="image/png" href="{{ asset(config('coven.brand.mark')) }}">
        <link rel="apple-touch-icon" href="{{ asset(config('coven.brand.touch_icon', config('coven.brand.mark'))) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/coven-mark.svg') }}">
    @endif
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
            <img src="{{ asset('images/bu-lighthouse.webp') }}" alt="" width="555" height="831" decoding="async" fetchpriority="high">
        </div>
    </main>
    @stack('modals')

    {{-- Show/hide for password fields. Without script the field simply stays hidden. --}}
    <script>
        document.querySelectorAll('[data-reveal]').forEach((button) => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            if (! input) return;
            button.hidden = false;
            button.addEventListener('click', () => {
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                button.setAttribute('aria-pressed', showing ? 'false' : 'true');
                button.textContent = showing ? button.dataset.show : button.dataset.hide;
            });
        });
    </script>
</body>
</html>

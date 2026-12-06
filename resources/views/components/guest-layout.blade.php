@php($brand = config('coven.brand.name', 'Coven Social'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('coven::partials.color-scheme')
    <title>{{ isset($title) ? $title.' · '.$brand : $brand }}</title>
    @include('coven::partials.meta', ['pageTitle' => $title ?? null])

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
    @stack('head')
</head>
<body class="coven-public coven-auth">
    <button type="button" class="cs-theme" aria-label="{{ __('Switch between light and dark') }}"
            onclick="window.covenSetTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark')">
        <x-coven::icon name="moon" class="cs-theme-moon" />
        <x-coven::icon name="sun" class="cs-theme-sun" />
    </button>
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

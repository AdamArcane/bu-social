@php($brand = config('bu.brand.name', 'BeU Social'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('bu::partials.color-scheme')
    @include('bu::partials.analytics')
    <title>{{ isset($title) ? $title.' · '.$brand : $brand }}</title>
    @include('bu::partials.meta', ['pageTitle' => $title ?? null, 'pageDescription' => $description ?? null])

    @if (config('bu.brand.mark'))
        <link rel="icon" type="image/png" href="{{ asset(config('bu.brand.mark')) }}">
        <link rel="apple-touch-icon" href="{{ asset(config('bu.brand.touch_icon', config('bu.brand.mark'))) }}">
        @include('bu::partials.pwa')
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/bu-mark.svg') }}">
    @endif
    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <link rel="stylesheet" href="{{ asset('css/bu-foundation.css') }}?v={{ filemtime(public_path('css/bu-foundation.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/bu-public.css') }}?v={{ filemtime(public_path('css/bu-public.css')) }}">
    @stack('head')
</head>
<body class="bu-public bu-auth">
    <button type="button" class="cs-theme" aria-label="{{ __('Switch between light and dark') }}"
            onclick="window.buSetTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark')">
        <x-bu::icon name="moon" class="cs-theme-moon" />
        <x-bu::icon name="sun" class="cs-theme-sun" />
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

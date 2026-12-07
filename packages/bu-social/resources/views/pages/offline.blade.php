{{--
    Shown by the service worker when there is no connection. Self-contained on purpose: it is cached
    once, so it cannot lean on the hashed stylesheet or on web fonts. Nothing personal is on it.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <title>{{ __('Offline') }} · {{ config('bu.brand.name') }}</title>
    <style>
        :root { --canvas: #f8f1e9; --ink: #141216; --muted: #51474e; --accent: #a61d5c; }
        @media (prefers-color-scheme: dark) { :root { --canvas: #141216; --ink: #f8f1e9; --muted: #c9bcc4; --accent: #ff4f9e; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100dvh; display: grid; place-items: center; padding: 2rem; background: var(--canvas); color: var(--ink); font: 1rem/1.6 ui-sans-serif, system-ui, sans-serif; text-align: center; }
        main { max-width: 22rem; }
        img { width: 5rem; height: 5rem; border-radius: 1.25rem; }
        h1 { margin: 1.25rem 0 .5rem; font: 500 1.75rem/1.25 ui-serif, Georgia, serif; }
        p { margin: 0 0 1.5rem; color: var(--muted); }
        button { font: inherit; font-weight: 500; padding: .7rem 1.4rem; border: 0; border-radius: 999px; background: var(--ink); color: var(--canvas); cursor: pointer; }
        button:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <img src="{{ '/'.ltrim(config('bu.brand.app_icon_small'), '/') }}" alt="">
        <h1>{{ __('You’re offline') }}</h1>
        <p>{{ __('We can’t reach :brand right now. Check your connection, and everything will be here when you’re back.', ['brand' => config('bu.brand.name')]) }}</p>
        <button type="button" onclick="location.reload()">{{ __('Try again') }}</button>
    </main>
</body>
</html>

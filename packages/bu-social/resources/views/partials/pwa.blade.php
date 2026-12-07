{{--
    What lets a phone install the site as an app: the manifest, and the tags iOS reads instead of it.
    The status bar colour follows the light or dark choice through the theme-color tag in color-scheme.
--}}
<link rel="manifest" href="{{ route('bu.manifest', [], false) }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ config('bu.brand.name') }}">
<meta name="apple-mobile-web-app-status-bar-style" content="default">

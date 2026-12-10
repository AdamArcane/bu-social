{{--
    Search and link-preview tags for public pages. A page passes $pageTitle and $pageDescription;
    the landing passes neither and gets the brand's own. Everything else reads from config('bu.brand'),
    so a new tagline or share card is an environment change, not a template change.
--}}
@php
    $brand = (string) config('bu.brand.name');
    $tagline = (string) config('bu.brand.tagline');
    $description = $pageDescription ?? trim(($tagline !== '' ? rtrim($tagline, '.').'. ' : '').config('bu.brand.description'));
    $canonical = \bu\Social\Support\PublicPages::url(request()->getPathInfo());
    $pageTitle = $pageTitle ?? null;
    $shareTitle = $pageTitle ? $pageTitle.' · '.$brand : trim($brand.($tagline !== '' ? ' · '.$tagline : ''));
    $shareImage = config('bu.brand.share_image');
@endphp
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $brand }}">
<meta property="og:title" content="{{ $shareTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
@if ($shareImage)
    <meta property="og:image" content="{{ asset($shareImage) }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $shareTitle }}">
    <meta name="twitter:card" content="summary_large_image">
@else
    <meta name="twitter:card" content="summary">
@endif

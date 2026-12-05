@props(['heading' => null])

<div class="cs-logo">
    {{ $logo }}
</div>

<div class="cs-card">
    @if ($heading)
        <h1 class="cs-heading">{{ $heading }}</h1>
    @endif

    {{ $slot }}
</div>

<p class="cs-home"><a href="/">&larr; {{ __('Back to home') }}</a></p>

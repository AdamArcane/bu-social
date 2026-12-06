@props(['heading' => null, 'accent' => null, 'lede' => null])

<div class="cs-logo">
    {{ $logo }}
    @if (filled(config('coven.brand.tagline')))
        <p class="cs-tagline">{{ config('coven.brand.tagline') }}</p>
    @endif
</div>

<div class="cs-card">
    @if ($heading)
        <h1 class="cs-heading">{{ $heading }}@if ($accent) <em>{{ $accent }}</em>@endif</h1>
    @endif
    @if ($lede)
        <p class="cs-lede">{{ $lede }}</p>
    @endif

    <div @class(['cs-card-body' => $heading || $lede])>
        {{ $slot }}
    </div>
</div>

<p class="cs-home"><a href="{{ url('/') }}"><span aria-hidden="true">&larr;</span> {{ __('Back to home') }}</a></p>

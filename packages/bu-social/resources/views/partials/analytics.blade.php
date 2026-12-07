{{--
    Page-view analytics from our own Umami server. Renders nothing unless both values are set.
    It sends page views only, and stays silent for browsers that ask not to be tracked.
--}}
@if (config('bu.analytics.url') && config('bu.analytics.website_id'))
    <script defer src="{{ rtrim(config('bu.analytics.url'), '/') }}/script.js" data-website-id="{{ config('bu.analytics.website_id') }}" data-do-not-track="true"></script>
@endif

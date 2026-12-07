{{--
    Anonymous interaction recording (Umami recorder.js) for the public landing page only: never include
    this in a signed-in or sign-in layout. Off unless BU_ANALYTICS_RECORDER is on, and skipped for
    browsers that send Do Not Track or Global Privacy Control, because the recorder does not read them itself.
--}}
@if (config('bu.analytics.recorder') && config('bu.analytics.url') && config('bu.analytics.website_id') && ! request()->hasHeader('DNT') && ! request()->hasHeader('Sec-GPC'))
    <script defer src="{{ rtrim(config('bu.analytics.url'), '/') }}/recorder.js" data-website-id="{{ config('bu.analytics.website_id') }}"></script>
@endif

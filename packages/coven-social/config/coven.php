<?php

return [
    /*
     * The product name is a working title. Everything user-facing reads it from here,
     * so a rename is one environment variable rather than a search-and-replace.
     */
    'brand' => [
        'name' => env('COVEN_BRAND_NAME', 'Coven Social'),
        'tagline' => env('COVEN_BRAND_TAGLINE', 'A quieter place to talk, listen and lift each other up.'),
    ],

    'feed' => [
        // Entries rendered per page before "load more" fetches the next batch.
        'page_size' => 20,

        // Followers fanned out to per queued chunk when a post is published.
        'fan_out_chunk' => 500,
    ],

    'compose' => [
        'max_length' => 5000,
    ],

    'messages' => [
        // Longest single message, in characters.
        'max_length' => 4000,

        // Pacing. Generous for real conversation, tight enough to stop a flood.
        'per_minute' => 30,
        'new_conversations_per_day' => 20,

        // First messages to people outside your circle (no follow, no shared group).
        'requests_per_day' => 5,

        // Store message text encrypted with the app key. Protects backups and database dumps;
        // it is not end-to-end encryption, since the server can still read messages.
        'encrypt' => true,
    ],

    /*
     * Live updates: the notification badge, an open conversation and the feed's "new posts" pill
     * stay current while a member has the app open. Polling is the baseline and always works; when
     * a websocket server is configured, content-free nudges make the same checks happen at once.
     */
    'live' => [
        // The whole feature. Off means pages only change when they are loaded.
        'enabled' => (bool) env('COVEN_LIVE_UPDATES', true),

        // Seconds between checks while the tab is visible. "connected" is the slower safety net
        // used while the websocket is up, in case a nudge was missed.
        'poll' => [
            'notifications' => 60,
            'conversation' => 20,
            'feed' => 90,
            'connected' => 300,
        ],

        // The path the browser opens the websocket on, on the page's own host and port. The web
        // server proxies it to Reverb, so no extra port is exposed (see .ddev/nginx/coven-live.conf).
        'socket_path' => env('COVEN_LIVE_SOCKET_PATH', '/coven-live'),

        // How long sending a nudge may wait on the websocket server before giving up, in seconds.
        'timeout' => 2,

        // The feed pill stops counting here and reads "20+ new posts".
        'feed_cap' => 20,
    ],
];

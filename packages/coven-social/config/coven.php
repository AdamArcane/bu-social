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

    'privacy' => [
        // The audience a new member's posts start with, until they choose their own default.
        'post_default' => 'friends',

        // How many people a Circle can hold. Small on purpose: it is for your closest people.
        'circle_limit' => 25,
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
];

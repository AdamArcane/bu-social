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
];

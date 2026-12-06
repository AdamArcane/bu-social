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

    /*
     * Encouragement. Every limit here exists so a gentle gesture can never become a flood.
     */
    'encouragement' => [
        // "Thinking of you" gestures one member can send in an hour.
        'warm_thoughts_per_hour' => 30,

        // Kind words one member can send in a day, and the longest one can be.
        'kind_words_per_day' => 10,
        'kind_word_max_length' => 500,

        // What "ask for company" after a check-in posts to your followers.
        'company_post' => 'I could use some company today.',

        // Days the weekly reflection is offered (0 = Sunday ... 6 = Saturday), in the member's timezone.
        'reflection_days' => [0, 6],

        // One prompt a week, in turn. Each is an invitation, never a requirement.
        'reflection_prompts' => [
            'What helped you this week, even a little?',
            'Who made this week a bit lighter?',
            'What is one small thing that went well?',
            'What are you ready to set down before next week?',
            'When did you feel most like yourself this week?',
        ],
    ],
];

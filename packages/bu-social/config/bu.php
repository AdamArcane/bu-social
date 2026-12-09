<?php

return [
    /*
     * The product name is a working title. Everything user-facing reads it from here,
     * so a rename is one environment variable rather than a search-and-replace.
     */
    'brand' => [
        'name' => env('BU_BRAND_NAME', 'BeU Social'),
        // BU reads as "be you". Shown under the name on the landing and sign-in pages, and in link previews.
        'tagline' => env('BU_BRAND_TAGLINE', 'A place to be you'),

        // The sentence search results and link previews show after the tagline.
        // The landing's "why the name" heading. Words between *stars* take the accent. Blank hides the story.
        'meaning' => env('BU_BRAND_MEANING', 'BU means *be you.*'),

        // The site this community belongs to, linked from the landing. Blank either value to drop the link.
        'parent' => [
            'name' => env('BU_BRAND_PARENT_NAME', 'Beautifully Uncensored'),
            'url' => env('BU_BRAND_PARENT_URL', 'https://beautifullyuncensored.com'),
        ],

        'description' => env('BU_BRAND_DESCRIPTION', 'You don’t have to fit in to belong. Find groups, have real conversations, and get to know people at your own pace.'),

        // Public paths. The mark is the lighthouse alone, sized for 32px; the logo adds the wordmark.
        'mark' => env('BU_BRAND_MARK', 'images/brand/bu-social-mark.png'),
        'touch_icon' => env('BU_BRAND_TOUCH_ICON', 'images/brand/apple-touch-icon.png'),
        'logo' => env('BU_BRAND_LOGO', 'images/brand/bu-social-logo.png'),

        // The installed app: square icons on the cream background. The maskable one keeps the mark
        // inside the centre 60% so phones can crop it to a circle or squircle.
        'app_icon' => env('BU_BRAND_APP_ICON', 'images/brand/icon-512.png'),
        'app_icon_small' => env('BU_BRAND_APP_ICON_SMALL', 'images/brand/icon-192.png'),
        'app_icon_maskable' => env('BU_BRAND_APP_ICON_MASKABLE', 'images/brand/icon-maskable-512.png'),

        // 1200×630 card that link previews (iMessage, Slack, Facebook) show for the site.
        'share_image' => env('BU_BRAND_SHARE_IMAGE', 'images/brand/bu-social-share.jpg'),
    ],

    /*
     * Who to write to, shown on the Terms, Privacy Policy and support pages (the app stores
     * require a public contact). `updated` is the date the legal text last changed; move it
     * whenever the Terms or Privacy Policy change.
     */
    'contact' => [
        'email' => env('BU_CONTACT_EMAIL', 'contact@beusocial.com'),
    ],
    'legal' => [
        'updated' => '2026-12-08',
        'minimum_age' => 16,
    ],

    /*
     * Page-view analytics from our own Umami server. Off unless both values are set, so local
     * development and tests send nothing. `url` is the server's address with no trailing slash
     * (the tracker is loaded from `url`/script.js). Page views only: no member identifiers, no
     * custom events, and no session recording.
     */
    'analytics' => [
        'url' => env('BU_ANALYTICS_URL'),
        'website_id' => env('BU_ANALYTICS_WEBSITE_ID'),
        // Anonymous interaction recording (Umami recorder.js), the source of click maps and replays.
        // Off by default and only ever loaded on the public landing page. Masking (set the Mask Level
        // to strict) and the sample rate live in the Umami dashboard, not here.
        'recorder' => (bool) env('BU_ANALYTICS_RECORDER', false),
    ],

    /*
     * Uploaded photos. Every upload is resized and re-encoded as WebP before it is stored, and the
     * original is never kept. Each environment names its disks (no defaults, a missing value
     * fails the upload): `public` and `local` store on this server, `r2` (config/filesystems.php)
     * on Cloudflare R2. Photos inside posts are only for the people the post is for, so they stay
     * behind a permission check and live on the private disk.
     */
    'media' => [
        // Public files, such as avatars, served straight from the disk's public URL (a CDN for r2).
        'disk' => env('BU_MEDIA_DISK'),
        // Files served only through the app after a permission check, such as photos in posts.
        'private_disk' => env('BU_MEDIA_PRIVATE_DISK'),
        // Longest edge, in pixels, by kind of upload.
        'sizes' => ['avatar' => 512, 'photo' => 1600, 'cover' => 1600, 'promotion' => 960],
        'quality' => 82,
    ],

    /*
     * Videos members upload. Kept as uploaded (no conversion) on the private disk, so only MP4 and
     * WebM, which browsers play natively. Both limits are enforced on the server when the file
     * arrives and again when the post is saved. `max_kb` also needs upload_max_filesize and
     * post_max_size in PHP, and client_max_body_size in nginx, set above it.
     */
    'video' => [
        'max_kb' => 51200,
        'max_seconds' => 60,
    ],

    /*
     * Donations. BeU Social is free for everyone and carries no ads; members who can spare a little
     * keep it running. Nothing about donating appears anywhere until a URL is set, here or by an
     * administrator under Admin > Settings > Donations (which wins over this file).
     */
    /*
     * Videos from other sites. The one allowlist: a pasted link is accepted only when its host is
     * listed here, exactly (youtube.com.example.com is not youtube.com), and only these two
     * platforms are understood. The embed itself is always built from the platform and the video
     * id, never from the pasted address. `embed_host` is where the player loads from, and is the
     * only place the Content-Security-Policy lets a page frame. `thumbnail_host` is the one host a
     * thumbnail is fetched from, once, when the post is saved; visitors never contact it.
     */
    'embeds' => [
        'youtube' => [
            'name' => 'YouTube',
            'hosts' => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com'],
            'embed_host' => 'www.youtube-nocookie.com',
            'thumbnail_host' => 'i.ytimg.com',
        ],
        'vimeo' => [
            'name' => 'Vimeo',
            'hosts' => ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'],
            'embed_host' => 'player.vimeo.com',
            'thumbnail_host' => 'i.vimeocdn.com',
        ],
    ],

    'donations' => [
        // An external page that takes the money. Defaults to the Stripe payment links on the Arcane Tech
        // account (any amount, preset $5; and $5 a month). Set the env value empty to turn donations off.
        'url' => env('BU_DONATION_URL', 'https://donate.stripe.com/eVqfZgfE07K68Qo4aQ1gs01'),

        // Optional second link for a small monthly gift. Shown beside the first only when set.
        'monthly_url' => env('BU_DONATION_MONTHLY_URL', 'https://buy.stripe.com/28E7sKbnK3tQaYw6iY1gs02'),

        // The monthly button's words. Keep the amount in step with the Stripe price behind the link.
        'monthly_label' => 'Give $5 a month',

        // Optional. One honest figure for what running the site costs, such as "about $40 a month".
        // Left out of the page while empty. Never guess it: only put a number here you can stand behind.
        'monthly_cost' => env('BU_MONTHLY_COST'),

        // What donations pay for. Edit to match the real bills; an amount is optional and only
        // shown when set, as written (for example '$12 a month').
        'costs' => [
            ['label' => 'Hosting and the database', 'amount' => null],
            ['label' => 'Email delivery', 'amount' => null],
            ['label' => 'Backups', 'amount' => null],
            ['label' => 'The domain name', 'amount' => null],
        ],
    ],

    'feed' => [
        // Entries rendered per page before "load more" fetches the next batch.
        'page_size' => 20,

        // Followers fanned out to per queued chunk when a post is published.
        'fan_out_chunk' => 500,
    ],

    // The reactions a member can leave on a post, in the order the picker shows them. This is the
    // one place to change them. `key` is stored (at most 24 characters), `label` names the emoji for
    // screen readers and tooltips, `emoji` is all the picker and the counts show. The first entry is
    // the default: a plain tap on a post reacts with it. Removing a key does not convert reactions
    // already stored under it, so they stop being counted; change a key with a migration.
    'reactions' => [
        'like' => ['label' => 'Like', 'emoji' => '👍'],
        'hug' => ['label' => 'Hug', 'emoji' => '🫂'],
        'strength' => ['label' => 'Sending strength', 'emoji' => '💪'],
        'proud' => ['label' => 'Proud of you', 'emoji' => '🌟'],
        'seen' => ['label' => 'I see you', 'emoji' => '🫶'],
        'me-too' => ['label' => 'Me too', 'emoji' => '🙋'],
        'laugh' => ['label' => 'Haha', 'emoji' => '😂'],
        'sad' => ['label' => 'Sad', 'emoji' => '😢'],
    ],

    /*
     * The optional "about you" fields on a profile. The choice lists are label by key: the key is what
     * is stored, so a label can be reworded without touching anyone's profile.
     */
    'profile' => [
        'reasons' => [
            'healing' => 'Healing',
            'encouragement' => 'Encouragement',
            'belonging' => 'Belonging',
            'conversation' => 'A real conversation',
        ],
        'seeking' => [
            'someone-to-talk-to' => 'Someone to talk to',
            'a-group' => 'A group',
            'encouragement' => 'Encouragement',
        ],

        // The one question every member can answer on their profile.
        'say_hi_question' => 'What is something small that made you smile lately?',

        // How many interests a member lists, when they list any.
        'interests_min' => 3,
        'interests_max' => 5,
    ],

    'privacy' => [
        // The audience a new member's posts start with, until they choose their own default.
        'post_default' => 'friends',

        // How many people a Circle can hold. Small on purpose: it is for your closest people.
        'circle_limit' => 25,
    ],

    /*
     * The digest email: how much each section shows at most. Which sections appear, how often it goes
     * out and the Postmark settings are chosen by an admin under Community > Digest settings.
     */
    'digest' => [
        'posts' => 5,
        'new_members' => 6,
        'groups' => 5,
        'excerpt_length' => 160,
    ],

    'welcome' => [
        // Days after finishing the welcome flow that a member counts as new: they get a "New" chip
        // and appear in the "New here" card on other members' Home.
        'window_days' => 7,

        // How many new members the "New here" card shows at most.
        'home_limit' => 2,
    ],

    'onboarding' => [
        // Days after finishing the welcome flow that the "first week" card stays on Home.
        'first_week_days' => 14,

        // How many people to suggest in the welcome flow.
        'people_suggestions' => 6,

        // The group a new member is nudged to say hello in. Must be a starter-group slug.
        'introductions_group' => env('BU_INTRODUCTIONS_GROUP', 'the-front-porch'),
    ],

    /*
     * Bump the version when the guidelines change in substance. Members who agreed to an
     * earlier version see a short "we updated our guidelines" note rather than a re-agreement.
     */
    'guidelines' => [
        'version' => '2026-12-06',
    ],

    /*
     * Support and crisis resources, shown on /support without signing in. Defaults are for the
     * United States plus an international directory; replace or localise them here.
     * Check every number and link before launch: they are lifelines, not decoration.
     */
    'support' => [
        'emergency' => [
            'label' => 'If you or someone else is in immediate danger',
            'detail' => 'Call your local emergency number. In the United States, that is 911.',
            'phone' => '911',
        ],
        'resources' => [
            [
                'name' => '988 Suicide & Crisis Lifeline',
                'region' => 'United States',
                'detail' => 'Free and confidential, 24 hours a day. For any kind of emotional distress, not only thoughts of suicide.',
                'actions' => [
                    ['label' => 'Call 988', 'href' => 'tel:988', 'icon' => 'phone'],
                    ['label' => 'Text 988', 'href' => 'sms:988', 'icon' => 'message'],
                    ['label' => 'Chat online', 'href' => 'https://988lifeline.org/chat/', 'icon' => 'globe'],
                ],
            ],
            [
                'name' => 'Crisis Text Line',
                'region' => 'United States',
                'detail' => 'Text with a trained volunteer crisis counselor, 24 hours a day.',
                'actions' => [
                    ['label' => 'Text HOME to 741741', 'href' => 'sms:741741?&body=HOME', 'icon' => 'message'],
                    ['label' => 'Website', 'href' => 'https://www.crisistextline.org/', 'icon' => 'globe'],
                ],
            ],
            [
                'name' => 'Find a Helpline',
                'region' => 'Everywhere else',
                'detail' => 'A directory of free, confidential helplines in many countries, searchable by what you are going through.',
                'actions' => [
                    ['label' => 'Find a helpline', 'href' => 'https://findahelpline.com/', 'icon' => 'globe'],
                ],
            ],
        ],
    ],

    'safety' => [
        // Who is emailed when a member reports they are worried about someone. Empty means
        // every administrator (super admins and ADMIN_EMAILS).
        'urgent_recipients' => array_filter(array_map('trim', explode(',', (string) env('BU_SAFETY_EMAILS', '')))),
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

        // First messages that land as requests (from outside your Circle and friends, by default).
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
        'enabled' => (bool) env('BU_LIVE_UPDATES', true),

        // Seconds between checks while the tab is visible. "connected" is the slower safety net
        // used while the websocket is up, in case a nudge was missed.
        'poll' => [
            'notifications' => 60,
            'conversation' => 20,
            'feed' => 90,
            'connected' => 300,
        ],

        // The path the browser opens the websocket on, on the page's own host and port. The web
        // server proxies it to Reverb, so no extra port is exposed (see .ddev/nginx/bu-live.conf).
        'socket_path' => env('BU_LIVE_SOCKET_PATH', '/bu-live'),

        // How long sending a nudge may wait on the websocket server before giving up, in seconds.
        'timeout' => 2,

        // The feed pill stops counting here and reads "20+ new posts".
        'feed_cap' => 20,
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

        // What "ask for company" after a check-in posts to your friends.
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

    /*
     * Browser push. Make the key pair once with
     * `php artisan tinker --execute 'print_r(Minishlink\WebPush\VAPID::createVapidKeys());'` and keep the
     * private key secret. With any of the three missing, push stays off and the settings page says so.
     */
    'push' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        // A mailto: or https: contact the push services can reach if something goes wrong.
        'subject' => env('VAPID_SUBJECT'),
    ],
];

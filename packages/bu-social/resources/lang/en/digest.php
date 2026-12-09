<?php

/*
 * Every word of the digest email and its unsubscribe page, in one place. Edit freely.
 *
 * :brand is the app name, :period is "month" or "week" depending on how often the digest is
 * sent, :name is the member's first name. Keep the words free of counts and rankings.
 */
return [
    'frequency' => [
        'monthly' => ['label' => 'Monthly', 'word' => 'month'],
        'weekly' => ['label' => 'Weekly', 'word' => 'week'],
    ],

    'subject' => 'A gentle look back at your :period on :brand',
    'preheader' => 'A few things from your people and your groups, whenever you have a moment.',
    'greeting' => 'Hi :name,',
    'intro' => 'Here is a little of what has been happening around you this :period. There is no need to catch up on everything. Look at whatever feels good.',

    'posts' => [
        'title' => 'From people close to you',
        'intro' => 'A few posts from your Circle and your friends that you might enjoy.',
        'empty' => 'It was a quiet :period from your Circle and friends, and that is perfectly fine.',
    ],
    'new_members' => [
        'title' => 'New faces',
        'intro' => 'These people joined recently. A friendly hello can mean a lot.',
        'empty' => 'No one new joined this :period.',
    ],
    'groups' => [
        'title' => 'In your groups',
        'intro' => 'Conversations have been happening in these groups of yours.',
        'empty' => 'Your groups were quiet this :period.',
    ],

    'cta' => 'Come and see how everyone is doing',
    'sign_off' => 'Be kind to yourself,',
    'sign_off_name' => 'The :brand team',

    'footer' => 'You are getting this because you are a member of :brand. We send it once a :period. If you would rather not receive it, you can :unsubscribe.',
    'unsubscribe_link' => 'unsubscribe here',

    'unsubscribed' => [
        'title' => 'You are unsubscribed',
        'body' => 'We will not send you the :brand digest any more. Nothing else about your account has changed.',
        'change_of_heart' => 'Changed your mind? You can turn the digest back on any time in Edit profile.',
        'cta' => 'Go to :brand',
    ],

    'setting' => [
        'label' => 'Email me a digest',
        'hint' => 'A short, kind round-up of what your people and groups have been up to. Sent once a :period.',
    ],

    'not_configured' => 'The digest cannot be sent yet. Set the Postmark server token, the from address and the message stream under Community > Digest settings.',
];

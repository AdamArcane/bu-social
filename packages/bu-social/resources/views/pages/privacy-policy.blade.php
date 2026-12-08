@php
    $brand = config('bu.brand.name');
    $email = config('bu.contact.email');
@endphp
<x-bu::legal-page :title="__('Privacy Policy')" :intro="__('We collect what we need to run :brand and nothing to sell. Here is exactly what we keep, who sees it, and how to take it back.', ['brand' => $brand])">
    <section>
        <h2>{{ __('What we collect') }}</h2>
        <ul>
            <li>{{ __('Your account: name, email address, and a password we store only in scrambled form.') }}</li>
            <li>{{ __('What you add: your profile, posts, photos, videos, comments, group activity, messages, and the people you follow or add to your Circle.') }}</li>
            <li>{{ __('Your settings: privacy levels, notification and message preferences, who you have muted or blocked.') }}</li>
            <li>{{ __('Basic technical data needed to keep you signed in and the site safe, such as your session and your IP address in server logs.') }}</li>
            <li>{{ __('Page-view statistics, such as which pages are visited and from what kind of device, counted by analytics software we run ourselves. It sets no cookies, and it is not given your name or account.') }}</li>
            <li>{{ __('On our public home page only, anonymous recordings of how visitors move, click and scroll, with all text and form fields masked. Nothing is recorded once you are signed in, and nothing is recorded if your browser sends Do Not Track.') }}</li>
            <li>{{ __('If you turn on push notifications: a device address from your phone or browser, so we can send them. It never contains what a notification says.') }}</li>
        </ul>
    </section>

    <section>
        <h2>{{ __('Who can see it') }}</h2>
        <p>{{ __('You decide. Posts and profile details are shown only to the people your privacy levels allow: Circle, Friends, Friends of friends, or Others. Messages are visible only to the people in the conversation. The people who run :brand can see reports and, when needed to keep members safe, the content reported.', ['brand' => $brand]) }}</p>
    </section>

    <section>
        <h2>{{ __('What we do not do') }}</h2>
        <ul>
            <li>{{ __('We do not show ads, and we do not sell or rent your information.') }}</li>
            <li>{{ __('We do not scan your posts or messages to profile you, and we use no advertising trackers. Our page-view statistics are never sold or shared, and they respect your browser’s Do Not Track setting.') }}</li>
            <li>{{ __('We do not build a public profile of you for search engines beyond what you choose to make public.') }}</li>
        </ul>
    </section>

    <section>
        <h2>{{ __('Who helps us run it') }}</h2>
        <ul>
            <li>{{ __('Our hosting provider, which stores the site and its database.') }}</li>
            <li>{{ __('Cloudflare, which stores uploaded photos and videos. Photos and videos inside posts are kept private and are served only to the people the post is for, through links that stop working minutes after they are made.') }}</li>
            <li>{{ __('YouTube or Vimeo, only if a post or comment carries a video from them and you press play. Until you do, nothing loads from them, and the picture shown before you press play is kept by us rather than fetched from them. Once you press play, the video plays from their servers, so they can see your IP address and may set their own cookies, under their own privacy policies.') }}</li>
            <li>{{ __('An email service, to send sign-in, password and safety emails.') }}</li>
            <li>{{ __('Bunny Fonts, which serves the typefaces and sees your IP address when a page loads.') }}</li>
            <li>{{ __('Stripe, only if you choose to donate. We never see your card details.') }}</li>
            <li>{{ __('Apple, Google or your browser’s push service, only if you turn on push notifications, and only to deliver a message that says something new is waiting.') }}</li>
        </ul>
    </section>

    <section>
        <h2>{{ __('If your account is paused or closed') }}</h2>
        <p>{{ __('When a moderator pauses or closes an account, we keep a record of it: who it was, what the moderator saw and told you, the dates, and anything you write to us in an appeal and our written answer. Only administrators can read it. We keep it so we can be fair, answer your appeal, and show what we did.') }}</p>
        <p>{{ __('For a closed account we also keep a one-way scramble (a hash) of your email address. Nobody can read your address from it. It only lets us recognise that address if it is used to sign up again, so the closure holds.') }}</p>
        <p>{{ __('We delete the record of a pause, with its appeals, twelve months after the pause ends. Records of a closure, and the hash, are kept for as long as the closure stands, so that it can hold. If we lift a closure, the hash no longer blocks anything.') }}</p>
    </section>

    <section>
        <h2>{{ __('How long we keep it') }}</h2>
        <p>{{ __('For as long as you have an account. When you delete your account, your profile, posts, photos, videos and messages you sent are deleted. Conversations you started are removed for everyone in them. Server logs and backups are cleared on a rolling schedule. The one thing that can remain is the record of a closure, as described above.') }}</p>
    </section>

    <section>
        <h2>{{ __('Your choices') }}</h2>
        <ul>
            <li>{{ __('Edit or remove your posts and profile details at any time.') }}</li>
            <li>{{ __('Change who sees what in') }} <a href="{{ route('bu.privacy') }}">{{ __('Privacy and your Circle') }}</a>.</li>
            <li>{{ __('Delete your account from Account & security.') }}</li>
            <li>{{ __('Ask for a copy of your information, or ask a question, by writing to us.') }}</li>
        </ul>
    </section>

    <section>
        <h2>{{ __('Children') }}</h2>
        <p>{{ __(':brand is not for anyone under :age. If you believe a younger person has joined, write to us and we will remove the account.', ['brand' => $brand, 'age' => config('bu.legal.minimum_age')]) }}</p>
    </section>

    <section>
        <h2>{{ __('Changes and contact') }}</h2>
        <p>{{ __('If we change this policy in a way that matters, we will tell members in the app first.') }} {{ __('Write to us at') }} <a href="mailto:{{ $email }}">{{ $email }}</a>. {{ __('The rules for using :brand are in our', ['brand' => $brand]) }} <a href="{{ route('bu.terms') }}">{{ __('Terms of Service') }}</a>.</p>
    </section>
</x-bu::legal-page>

@php
    $brand = config('bu.brand.name');
    $email = config('bu.contact.email');
@endphp
<x-bu::legal-page :title="__('Terms of Service')" :intro="__('The short version: be kind, be honest, keep your account safe, and we will look after this place. These are the rules for using :brand.', ['brand' => $brand])">
    <section>
        <h2>{{ __('Who can join') }}</h2>
        <p>{{ __('You must be at least :age years old. You need an email address you can read, and you agree to give us true information about it. One person, one account: please do not pretend to be someone else.', ['age' => config('bu.legal.minimum_age')]) }}</p>
    </section>

    <section>
        <h2>{{ __('Your account') }}</h2>
        <p>{{ __('Keep your password to yourself, and tell us if you think someone else has used your account. You are responsible for what happens under your account.') }}</p>
    </section>

    <section>
        <h2>{{ __('What you share') }}</h2>
        <p>{{ __('What you post is yours. You give :brand permission to store it and show it to the people you chose in your privacy settings, and only for as long as you keep it here. Do not post anything you do not have the right to share, such as other people’s private information or photos you do not own.', ['brand' => $brand]) }}</p>
        <p>{{ __('Everything you share must follow our') }} <a href="{{ route('bu.guidelines') }}">{{ __('community guidelines') }}</a>.</p>
    </section>

    <section>
        <h2>{{ __('Keeping this place safe') }}</h2>
        <p>{{ __('You can mute, block and report people and posts. We read reports, and we may remove content or warn you. If someone’s account has to be paused or closed, what happens is described in the next section.') }}</p>
        <p>{{ __(':brand is peer support and community, not medical care, therapy or crisis help. We are not watching around the clock. If you or someone else needs help now, please use the', ['brand' => $brand]) }} <a href="{{ route('bu.support') }}">{{ __('support page') }}</a>.</p>
    </section>

    <section id="account-restrictions">
        <h2>{{ __('If your account is paused or closed') }}</h2>
        <p>{{ __('We would rather you stay. Here is what happened, and how to talk to us.') }}</p>
        <p>{{ __('We may pause an account for a while, or close it, when someone harms other members, harasses or threatens them, posts hateful or sexual content, spams or runs scams, pretends to be someone else, or breaks these terms in another serious way. Where it can be fixed with a conversation, we start there.') }}</p>
        <ul>
            <li>{{ __('We always say why. You get an email, and a page you can open without signing in, with what a moderator told us.') }}</li>
            <li>{{ __('A pause has an end date, and your account opens again on its own on that day. A closure stays until we lift it. We keep closures for the worst cases.') }}</li>
            <li>{{ __('Nothing you posted is deleted. While your account is paused or closed, your profile, posts, comments, group posts and messages are hidden from other members. They come back when it ends.') }}</li>
            <li>{{ __('You can delete your account whatever has happened, even while it is paused or closed. To ask for a copy of your information, write to us.') }}</li>
        </ul>
        <p>{{ __('To appeal, use the form on that page. A person reads every appeal and answers in writing by email, whether or not the answer is the one you hoped for. You can also write to :email, and we will be glad to hear from you, but only an appeal sent through the form counts as one. You can have one appeal open at a time.', ['email' => $email]) }}</p>
    </section>

    <section>
        <h2>{{ __('Leaving, and deleting your account') }}</h2>
        <p>{{ __('You can delete your account at any time from Account & security. Deleting it removes your profile, posts, photos and messages you sent, and cannot be undone. Conversations you started are removed for everyone in them.') }}</p>
    </section>

    <section>
        <h2>{{ __('No ads, no selling your data') }}</h2>
        <p>{{ __(':brand is free to use and has no ads. If you choose to give toward the running costs, it is a gift, it gives you nothing extra, and it is handled by Stripe.', ['brand' => $brand]) }}</p>
    </section>

    <section>
        <h2>{{ __('Our promises, and their limits') }}</h2>
        <p>{{ __('We work to keep :brand available and safe, but it is provided as it is, without guarantees, and it may change or have downtime. To the extent the law allows, we are not liable for losses from using it or from what other members post.', ['brand' => $brand]) }}</p>
    </section>

    <section>
        <h2>{{ __('Changes') }}</h2>
        <p>{{ __('If these terms change in a way that matters, we will tell members in the app before it takes effect. Continuing to use :brand after that means you accept the change.', ['brand' => $brand]) }}</p>
    </section>

    <section>
        <h2>{{ __('Contact') }}</h2>
        <p>{{ __('Questions about these terms:') }} <a href="mailto:{{ $email }}">{{ $email }}</a>. {{ __('How we handle your information is in our') }} <a href="{{ route('bu.privacy-policy') }}">{{ __('Privacy Policy') }}</a>.</p>
    </section>
</x-bu::legal-page>

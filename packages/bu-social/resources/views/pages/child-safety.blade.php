@php
    $brand = config('bu.brand.name');
    $email = config('bu.contact.email');
@endphp
<x-bu::legal-page :title="__('Child safety standards')" :intro="__(':brand has zero tolerance for child sexual abuse and exploitation. This page explains what is not allowed, how to tell us, and what we do when we are told.', ['brand' => $brand])">
    <section>
        <h2>{{ __('Our standard') }}</h2>
        <p>{{ __('Child sexual abuse material (CSAM) and any form of child sexual exploitation or abuse (CSAE) are banned here, without exception. Content or accounts that break this standard are removed, and the people behind them are removed from :brand.', ['brand' => $brand]) }}</p>
        <p>{{ __(':brand is for people aged :age and over. We do not knowingly allow anyone younger to hold an account.', ['brand' => $brand, 'age' => config('bu.legal.minimum_age')]) }}</p>
    </section>

    <section>
        <h2>{{ __('What is not allowed') }}</h2>
        <ul>
            <li>{{ __('Any sexual or sexualised image, video, drawing or text involving a child.') }}</li>
            <li>{{ __('Asking for, sharing, trading or linking to such material.') }}</li>
            <li>{{ __('Grooming: contacting a child to build trust for sexual purposes, or sending a child sexual content.') }}</li>
            <li>{{ __('Sexual extortion of a child, or threats to share their images.') }}</li>
            <li>{{ __('Encouraging, praising or making light of the sexual abuse or exploitation of children.') }}</li>
        </ul>
    </section>

    <section id="report">
        <h2>{{ __('How to report') }}</h2>
        <p>{{ __('In the app, open the menu on a post, a reply, a message or a profile and choose Report. Pick “Sexual content” if it fits, or “Something else” and tell us what you saw in the box. Your report is private, and the person you reported is not told who sent it.') }}</p>
        <p>{{ __('You can also write to us at') }} <a href="mailto:{{ $email }}">{{ $email }}</a>. {{ __('Please include a link to the post or profile and, if you can, the name it appears under. Please do not forward the material itself.') }}</p>
        <p>{{ __('If a child is in immediate danger, contact your local emergency number first.') }}</p>
    </section>

    <section>
        <h2>{{ __('What happens next') }}</h2>
        <ul>
            <li>{{ __('Every report is read by a person. We do not rely on automated decisions to close one.') }}</li>
            <li>{{ __('A moderator can remove the content, warn the member, or pause or close the account. Acting on one report settles every other open report about the same thing.') }}</li>
            <li>{{ __('Each moderator decision is written down, so we can see what was done and why.') }}</li>
            <li>{{ __('We are a small team and do not watch around the clock, but we look at reports as soon as we can and read the most serious ones first.') }}</li>
        </ul>
    </section>

    {{-- LEGAL REVIEW NEEDED before launch: the wording of this section, and what the team commits to, has not been checked by a lawyer. --}}
    <section id="authorities">
        <h2>{{ __('Working with authorities') }}</h2>
        <p>{{ __('When we find child sexual abuse material or exploitation on :brand, we keep a copy of the reported content and the report so that it can be handed to the authorities, and we report it to the relevant authorities as the law requires. We respond to valid legal requests from law enforcement and preserve evidence when we are asked to.', ['brand' => $brand]) }}</p>
        <p>{{ __('If you wrote to us about something like this, we may keep your message too, so that the authorities have the full picture.') }}</p>
    </section>

    <section>
        <h2>{{ __('Contact') }}</h2>
        <p>{{ __('Questions about this standard, or a report you want to make outside the app:') }} <a href="mailto:{{ $email }}">{{ $email }}</a>. {{ __('The rules for everyone are in our') }} <a href="{{ route('bu.guidelines') }}">{{ __('community guidelines') }}</a> {{ __('and') }} <a href="{{ route('bu.terms') }}">{{ __('Terms of Service') }}</a>.</p>
    </section>
</x-bu::legal-page>

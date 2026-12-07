@props(['profile', 'viewable' => false, 'time' => null, 'size' => 'sm', 'isYou' => false, 'edited' => null])
@php
    /** @var \Liberu\SocialNetwork\Profiles\Models\Profile $profile */
    $user = $profile->getRelation('user');
    $name = $user?->getAttribute('name') ?: $profile->handle;
    $avatar = \bu\Social\Support\Avatar::url($profile, $user);
@endphp
<div {{ $attributes->class('flex min-w-0 items-center gap-2.5') }}>
    <x-bu::avatar :name="$name" :url="$avatar" :size="$size" />
    <p class="min-w-0 truncate text-sm leading-tight">
        @if ($viewable)
            <a href="{{ route('bu.profile', ['handle' => $profile->handle]) }}" wire:navigate class="font-medium text-ink hover:underline hover:decoration-line-strong hover:underline-offset-4">{{ $name }}</a>
        @else
            <span class="font-medium text-ink">{{ $name }}</span>
        @endif
        @if ($isYou)
            <span class="ml-1 rounded-full bg-calm-soft px-1.5 py-0.5 align-middle text-[0.6rem] font-medium tracking-wide text-calm-text uppercase">{{ __('You') }}</span>
        @endif
        @if ($time)
            <span class="text-ink-faint" aria-hidden="true"> &middot; </span>
            <time class="text-ink-muted" datetime="{{ $time->toIso8601String() }}" title="{{ $time->translatedFormat('l j F Y, H:i') }}">{{ $time->diffForHumans(short: true) }}</time>
        @endif
        @if ($edited)
            <x-bu::edited :at="$edited" class="text-ink-muted" />
        @endif
    </p>
</div>

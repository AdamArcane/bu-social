@props(['campaign', 'preview' => false])
{{--
    One Discover More promotion. The link is checked again here, so a campaign whose address stopped
    being approved can never reach a member's screen. In a preview the button is not a link.
--}}
@php($image = \bu\Social\Promotions\CampaignImage::url($campaign))
<section aria-labelledby="discover-{{ $campaign->id }}" {{ $attributes->class('overflow-hidden rounded-card border border-line bg-surface shadow-soft') }}>
    @if ($image)
        <img src="{{ $image }}" alt="{{ $campaign->image_alt }}" loading="lazy" decoding="async" class="aspect-video w-full bg-surface-sunken object-cover">
    @endif
    <div class="p-5">
        <h2 class="text-xs font-medium tracking-[0.08em] text-ink-muted uppercase">{{ __('Discover More') }}</h2>
        <h3 id="discover-{{ $campaign->id }}" class="mt-2.5 font-display text-lg leading-snug font-medium text-ink">{{ $campaign->title }}</h3>
        <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">{{ $campaign->description }}</p>

        @php($classes = 'mt-4 inline-flex items-center gap-2 rounded-full border border-line-strong px-4 py-2 text-sm font-medium text-ink transition-colors duration-200')
        @if ($preview)
            <span class="{{ $classes }}">{{ $campaign->cta_label }} <x-bu::icon name="external" class="size-4" /></span>
        @else
            <a href="{{ \bu\Social\Promotions\Destination::tagged($campaign) }}" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer"
               class="{{ $classes }} hover:border-calm hover:bg-calm-soft/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-calm">
                {{ $campaign->cta_label }}
                <x-bu::icon name="external" class="size-4" />
                <span class="sr-only">{{ __(':title (opens in a new tab)', ['title' => $campaign->title]) }}</span>
            </a>
        @endif
    </div>
</section>

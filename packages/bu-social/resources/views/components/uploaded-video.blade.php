@props(['url', 'seconds' => null, 'description' => ''])
@php
    $label = \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags((string) $description))), 120);
    $length = $seconds === null ? null : sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
@endphp
{{-- A video a member uploaded. The address asks the app, which checks the viewer may watch it, then
     hands the browser a short-lived link to the file. Nothing plays by itself and the sound is left
     as the viewer has it. "#t=0.001" makes phones draw the first frame instead of a blank box. --}}
<figure {{ $attributes->class('overflow-hidden rounded-2xl border border-line/70 bg-ink') }}>
    <video controls playsinline preload="metadata" src="{{ $url }}#t=0.001"
           aria-label="{{ $label !== '' ? __('Video: :description', ['description' => $label]) : __('Video') }}"
           class="aspect-video max-h-[32rem] w-full bg-ink object-contain">
        {{ __('Your browser cannot play this video.') }}
    </video>
    @if ($length)
        <figcaption class="sr-only">{{ __('Video, :length long', ['length' => $length]) }}</figcaption>
    @endif
</figure>

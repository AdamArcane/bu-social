@props(['url', 'x' => 50, 'y' => 50, 'zoom' => 1])
{{-- A member's cover photo: the whole picture, moved and zoomed inside a wide band. The profile and the editor both draw it here, so the preview is what people see. --}}
<div {{ $attributes->class('relative aspect-[3/1] overflow-hidden bg-surface-sunken sm:aspect-[7/2]') }}
     style="--cover-x: {{ $x }}%; --cover-y: {{ $y }}%; --cover-zoom: {{ $zoom }}">
    <img src="{{ $url }}" alt="" aria-hidden="true" draggable="false" decoding="async"
         class="pointer-events-none size-full origin-[var(--cover-x)_var(--cover-y)] scale-[var(--cover-zoom)] object-cover [object-position:var(--cover-x)_var(--cover-y)] select-none">
</div>

{{--
    The Island scene: a calm sea, a small island and a low sun, drawn in the Island
    palette. Decorative only. It is cropped with "slice", so the sun and island sit
    near the middle and survive anything from a wide phone banner to a tall panel.
--}}
<svg {{ $attributes->class('coven-island-scene') }} viewBox="0 0 800 1000" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <linearGradient id="cis-sky" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#dfe7e4"/>
            <stop offset=".55" stop-color="#f1eee6"/>
            <stop offset="1" stop-color="#f3e3d8"/>
        </linearGradient>
        <linearGradient id="cis-sea" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#648b88"/>
            <stop offset=".45" stop-color="#3f5c5f"/>
            <stop offset="1" stop-color="#263b40"/>
        </linearGradient>
        <radialGradient id="cis-glow" cx=".5" cy=".5" r=".5">
            <stop offset="0" stop-color="#f3e3d8" stop-opacity=".9"/>
            <stop offset="1" stop-color="#f3e3d8" stop-opacity="0"/>
        </radialGradient>
    </defs>

    {{-- Sky, a soft glow and the low sun. --}}
    <rect width="800" height="580" fill="url(#cis-sky)"/>
    <circle cx="545" cy="505" r="190" fill="url(#cis-glow)"/>
    <circle cx="545" cy="520" r="62" fill="#c48767"/>

    {{-- A few thin clouds. --}}
    <g fill="#fbfaf6" opacity=".7">
        <rect x="90" y="300" width="210" height="7" rx="3.5"/>
        <rect x="140" y="318" width="120" height="5" rx="2.5"/>
        <rect x="520" y="250" width="170" height="6" rx="3"/>
    </g>

    {{-- The island: a far ridge, the island itself and a single tree. --}}
    <path d="M110 565c40-22 82-30 120-24 30 5 52 16 82 16 26 0 44-12 70-12 30 0 52 14 70 20H110z" fill="#c7bca5" opacity=".75"/>
    <path d="M170 566c22-44 58-78 102-90 26-7 48 2 66 22 14 15 26 30 46 38 20 8 38 16 52 30H170z" fill="#4a6d6a"/>
    <path d="M286 480c0-18 2-34 4-46" stroke="#263b40" stroke-width="4" fill="none" stroke-linecap="round"/>
    <path d="M290 436c-14-8-30-6-40 2m40-2c12-10 28-12 40-6m-40 6c-4-14 2-26 12-32" stroke="#263b40" stroke-width="4" fill="none" stroke-linecap="round"/>

    {{-- The sea, from the horizon down. --}}
    <rect y="560" width="800" height="440" fill="url(#cis-sea)"/>
    <rect y="560" width="800" height="3" fill="#dfe7e4" opacity=".6"/>

    {{-- The sun's reflection. --}}
    <g fill="#c48767">
        <rect x="490" y="578" width="110" height="5" rx="2.5" opacity=".8"/>
        <rect x="505" y="598" width="80" height="4" rx="2" opacity=".6"/>
        <rect x="520" y="617" width="52" height="4" rx="2" opacity=".45"/>
        <rect x="532" y="636" width="28" height="3" rx="1.5" opacity=".3"/>
    </g>

    {{-- Swells. Each band is wider than the frame so it can drift without a seam. --}}
    <g class="coven-island-swell coven-island-swell--slow">
        <path d="M-200 690c50-14 100-14 150 0s100 14 150 0 100-14 150 0 100 14 150 0 100-14 150 0 100 14 150 0 100-14 150 0 100 14 150 0V1000H-200z" fill="#3f5c5f" opacity=".55"/>
    </g>
    <g class="coven-island-swell">
        <path d="M-200 790c60-16 120-16 180 0s120 16 180 0 120-16 180 0 120 16 180 0 120-16 180 0 120 16 180 0V1000H-200z" fill="#263b40" opacity=".7"/>
        <path d="M-160 790c40-11 80-11 120 0m60 0c40-11 80-11 120 0m60 0c40-11 80-11 120 0m60 0c40-11 80-11 120 0m60 0c40-11 80-11 120 0" stroke="#648b88" stroke-width="3" fill="none" stroke-linecap="round" opacity=".55"/>
    </g>
    <g class="coven-island-swell coven-island-swell--slow">
        <path d="M-200 900c70-18 140-18 210 0s140 18 210 0 140-18 210 0 140 18 210 0 140-18 210 0 140 18 210 0V1000H-200z" fill="#1d2f33" opacity=".85"/>
    </g>
</svg>

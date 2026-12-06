{{-- Jetstream's account pages (profile, teams, API tokens) render inside the Coven shell. --}}
@php
    $heading = isset($header) ? '<header class="px-4 pt-6 pb-2 sm:px-1 lg:pt-10">'.$header.'</header>' : '';
@endphp
@include('coven::layouts.app', [
    'title' => $title ?? __('Account'),
    'slot' => new \Illuminate\Support\HtmlString($heading.'<div class="px-4 pt-4 sm:px-0">'.$slot.'</div>'),
])

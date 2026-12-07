@props(['text'])
{{-- A member's writing, as the restricted Markdown the editor makes. The only way it reaches a page. --}}
<div {{ $attributes->class('bu-prose') }}>{{ app(\bu\Social\Support\Markup::class)->html($text) }}</div>

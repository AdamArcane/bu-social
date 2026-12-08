@props(['at'])
{{-- "Edited 5m ago": says a post or comment was changed by its writer, and when. --}}
<span {{ $attributes }}>
    <span aria-hidden="true">&middot;</span>
    <time datetime="{{ $at->toIso8601String() }}" title="{{ __('Edited :when', ['when' => $at->translatedFormat('l j F Y, H:i')]) }}">{{ __('Edited :ago', ['ago' => $at->diffForHumans(short: true)]) }}</time>
</span>

@php($name = $author->user?->name ?? $author->handle)

@if (isset($viewableAuthors[$author->getKey()]))
    <x-filament::link :href="route('coven.profile', ['handle' => $author->handle])">
        {{ $name }}
    </x-filament::link>
@else
    <span>{{ $name }}</span>
@endif

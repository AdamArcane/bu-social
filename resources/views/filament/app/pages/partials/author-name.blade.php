@php($name = $author->user?->name ?? $author->handle)

@if (isset($viewableAuthors[$author->getKey()]))
    <x-filament::link :href="route('filament.app.pages.member-profile', ['profileId' => $author->getKey()])">
        {{ $name }}
    </x-filament::link>
@else
    <span>{{ $name }}</span>
@endif
